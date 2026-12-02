// Runs axe-core on the Contributor Hub screens of a local site and reports
// violations inside the plugin's own markup.
// Usage: node a11y.mjs <chrome.exe> <profile-dir>
import { spawn } from 'node:child_process';

const [ chromePath, profileDir ] = process.argv.slice( 2 );
const SITE = 'http://127.0.0.1:8899';
const PORT = 9334;
const PAGES = [
	{ name: 'meetings', path: '/wp-admin/admin.php?page=contributor-hub', context: '.contributor-hub' },
	{ name: 'meetings (filtered)', path: '/wp-admin/admin.php?page=contributor-hub&team=accessibility&days=30', context: '.contributor-hub' },
	{ name: 'starter tasks', path: '/wp-admin/admin.php?page=contributor-hub&tab=tasks', context: '.contributor-hub' },
	{ name: 'teams', path: '/wp-admin/admin.php?page=contributor-hub&tab=teams', context: '.contributor-hub' },
	{ name: 'dashboard widget', path: '/wp-admin/', context: '#contributor_hub_meetings' },
];
const sleep = ( ms ) => new Promise( ( r ) => setTimeout( r, ms ) );

// Log in and collect cookies.
const login = await fetch( `${ SITE }/wp-login.php`, {
	method: 'POST',
	redirect: 'manual',
	headers: { 'Content-Type': 'application/x-www-form-urlencoded', Cookie: 'wordpress_test_cookie=WP%20Cookie%20check' },
	body: 'log=admin&pwd=password&wp-submit=Log+In&testcookie=1',
} );
const cookies = login.headers.getSetCookie().map( ( c ) => {
	const [ pair ] = c.split( ';' );
	const i = pair.indexOf( '=' );
	return { name: pair.slice( 0, i ), value: pair.slice( i + 1 ), url: SITE };
} );
if ( ! cookies.some( ( c ) => c.name.startsWith( 'wordpress_logged_in' ) ) ) {
	console.log( 'ERROR login failed' );
	process.exit( 1 );
}

const axeSource = await ( await fetch( 'https://cdnjs.cloudflare.com/ajax/libs/axe-core/4.14.1/axe.min.js' ) ).text();

const chrome = spawn( chromePath, [ '--headless=new', `--remote-debugging-port=${ PORT }`, `--user-data-dir=${ profileDir }`, '--no-first-run', 'about:blank' ], { stdio: 'ignore' } );

let exitCode = 0;
try {
	for ( let i = 0; i < 30; i++ ) {
		try { await fetch( `http://127.0.0.1:${ PORT }/json/version` ); break; } catch { await sleep( 500 ); }
	}
	const target = await ( await fetch( `http://127.0.0.1:${ PORT }/json/new?about:blank`, { method: 'PUT' } ) ).json();
	const ws = new WebSocket( target.webSocketDebuggerUrl );
	await new Promise( ( r ) => { ws.onopen = r; } );
	let id = 0;
	const pending = new Map();
	const events = [];
	ws.onmessage = ( e ) => {
		const m = JSON.parse( e.data );
		if ( m.id && pending.has( m.id ) ) { pending.get( m.id )( m ); pending.delete( m.id ); } else if ( m.method ) { events.push( m.method ); }
	};
	const send = ( method, params = {} ) => new Promise( ( r ) => { const n = ++id; pending.set( n, r ); ws.send( JSON.stringify( { id: n, method, params } ) ); } );
	const evaluate = async ( expression ) => ( await send( 'Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true } ) ).result?.result?.value;

	await send( 'Page.enable' );
	await send( 'Network.enable' );
	await send( 'Network.setCookies', { cookies } );
	await send( 'Emulation.setDeviceMetricsOverride', { width: 1280, height: 900, deviceScaleFactor: 1, mobile: false } );

	for ( const page of PAGES ) {
		events.length = 0;
		await send( 'Page.navigate', { url: SITE + page.path } );
		for ( let i = 0; i < 120 && ! events.includes( 'Page.loadEventFired' ); i++ ) await sleep( 250 );
		await sleep( 500 );
		await send( 'Runtime.evaluate', { expression: axeSource } );
		const result = await evaluate( `axe.run(document.querySelector(${ JSON.stringify( page.context ) }) || document, { runOnly: { type: 'tag', values: ['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa','best-practice'] } }).then(r => JSON.stringify({ found: !!document.querySelector(${ JSON.stringify( page.context ) }), passes: r.passes.length, incomplete: r.incomplete.map(v => ({ id: v.id, n: v.nodes.length, target: v.nodes[0] && v.nodes[0].target.join(' ') })), violations: r.violations.map(v => ({ id: v.id, impact: v.impact, help: v.help, n: v.nodes.length, target: v.nodes.slice(0,3).map(n => n.target.join(' ')) })) }))` );
		const r = JSON.parse( result );
		const status = ! r.found ? 'FAIL' : r.violations.length ? 'FAIL' : 'PASS';
		if ( status === 'FAIL' ) exitCode = 1;
		console.log( `${ status } ${ page.name }: ${ r.found ? '' : 'screen not found; ' }${ r.violations.length } violations, ${ r.passes } rules passed, ${ r.incomplete.length } need manual review` );
		for ( const v of r.violations ) console.log( `     [${ v.impact }] ${ v.id }: ${ v.help } (${ v.n } nodes) e.g. ${ v.target.join( ' | ' ) }` );
		for ( const v of r.incomplete ) console.log( `     review: ${ v.id } (${ v.n }) e.g. ${ v.target }` );
	}

	// Keyboard: press Tab for real and check each stop inside the hub shows a focus indicator.
	await send( "Emulation.setFocusEmulationEnabled", { enabled: true } );
	events.length = 0;
	await send( "Page.navigate", { url: SITE + "/wp-admin/admin.php?page=contributor-hub&tab=tasks" } );
	for ( let i = 0; i < 120 && ! events.includes( "Page.loadEventFired" ); i++ ) await sleep( 250 );
	await sleep( 500 );
	await evaluate( "document.querySelector(\".contributor-hub h1\").setAttribute(\"tabindex\",\"-1\"); document.querySelector(\".contributor-hub h1\").focus(); true" );
	const stops = [];
	for ( let i = 0; i < 14; i++ ) {
		await send( "Input.dispatchKeyEvent", { type: "keyDown", key: "Tab", code: "Tab", windowsVirtualKeyCode: 9 } );
		await send( "Input.dispatchKeyEvent", { type: "keyUp", key: "Tab", code: "Tab", windowsVirtualKeyCode: 9 } );
		await sleep( 120 );
		stops.push( JSON.parse( await evaluate( `(() => { const el = document.activeElement; const s = getComputedStyle(el); const inHub = !!el.closest(".contributor-hub"); const ring = (s.outlineStyle !== "none" && parseFloat(s.outlineWidth) > 0) || s.boxShadow !== "none"; return JSON.stringify({ inHub, ring, fv: el.matches(":focus-visible"), tag: el.tagName.toLowerCase(), label: (el.innerText || el.value || el.name || el.id || "").trim().slice(0, 40) }); })()` ) ) );
	}
	const hubStops = stops.filter( ( s ) => s.inHub );
	const missing = hubStops.filter( ( s ) => ! s.ring );
	const kbOk = hubStops.length > 0 && missing.length === 0;
	if ( ! kbOk ) exitCode = 1;
	console.log( `${ kbOk ? "PASS" : "FAIL" } keyboard: ${ hubStops.length } Tab stops in the hub, ${ missing.length } without a visible focus indicator` );
	for ( const s of hubStops ) console.log( `     ${ s.ring ? "ok  " : "NONE" } ${ s.tag } "${ s.label }"` );
	ws.close();
} catch ( e ) {
	console.log( 'ERROR', e.message );
	exitCode = 1;
} finally {
	chrome.kill();
	process.exit( exitCode );
}
