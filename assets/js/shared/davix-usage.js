/*
 * Davix dashboard: one script for the AI Engine and every stand-alone plugin.
 *
 * The page is a grid of widgets. A widget declares the sizes it supports (1 or 2 columns, a compact and a tall height) and
 * draws itself for the size it is given: compact shows only the essential numbers; tall adds its own filters and graphs.
 * Widgets measure their own width (container queries in the CSS, charts redraw on resize), so each is correct at every size
 * on every screen. The layout (order, hidden widgets, sizes) is saved per person; each widget's own filters are remembered
 * in the browser.
 *
 * Data comes from Davix_Usage_UI::data() as JSON: AI usage rows for the AI widgets and each plugin's dashboard model
 * (key numbers, attention list, facts, chart, gauge) from the shared dashboard kit.
 */
( function () {
	'use strict';

	var PALETTE = [ '#4da3ff', '#ff64b4', '#22c55e', '#006fe6', '#b3d7ff', '#fc0082', '#ffc9e5', '#94a3b8' ];
	var NS = 'http://www.w3.org/2000/svg';
	var TONES = { ok: '#22c55e', warn: '#f5a524', bad: '#ef4444', info: '#4da3ff', off: '#64748b' };

	// ── small helpers ──────────────────────────────────────────────────────────
	function el( tag, cls, text ) {
		var n = document.createElement( tag );
		if ( cls ) { n.className = cls; }
		if ( text !== undefined && text !== null ) { n.textContent = text; }
		return n;
	}
	function svg( tag, attrs ) {
		var n = document.createElementNS( NS, tag );
		for ( var k in attrs ) { if ( Object.prototype.hasOwnProperty.call( attrs, k ) ) { n.setAttribute( k, attrs[ k ] ); } }
		return n;
	}
	function compact( n ) {
		n = Number( n ) || 0;
		if ( n >= 1e9 ) { return ( n / 1e9 ).toFixed( 1 ).replace( /\.0$/, '' ) + 'B'; }
		if ( n >= 1e6 ) { return ( n / 1e6 ).toFixed( 1 ).replace( /\.0$/, '' ) + 'M'; }
		if ( n >= 1e4 ) { return Math.round( n / 1e3 ) + 'K'; }
		if ( n >= 1e3 ) { return ( n / 1e3 ).toFixed( 1 ).replace( /\.0$/, '' ) + 'K'; }
		return String( Math.round( n ) );
	}
	function money( n ) {
		n = Number( n ) || 0;
		if ( n === 0 ) { return '$0'; }
		if ( n < 0.01 ) { return '$' + n.toFixed( 4 ); }
		if ( n < 10 ) { return '$' + n.toFixed( 2 ); }
		return '$' + Math.round( n ).toLocaleString();
	}
	function fmt( metric, n ) { return metric === 'cost' ? money( n ) : compact( n ); }
	function pad( n ) { return ( n < 10 ? '0' : '' ) + n; }
	function ymd( d ) { return d.getUTCFullYear() + '-' + pad( d.getUTCMonth() + 1 ) + '-' + pad( d.getUTCDate() ); }
	function parse( s ) { var p = s.split( '-' ); return new Date( Date.UTC( +p[ 0 ], +p[ 1 ] - 1, +p[ 2 ] ) ); }
	function addDays( s, n ) { var d = parse( s ); d.setUTCDate( d.getUTCDate() + n ); return ymd( d ); }
	function diffDays( a, b ) { return Math.round( ( parse( b ) - parse( a ) ) / 864e5 ); }
	function dayLabel( s ) { return parse( s ).toLocaleDateString( undefined, { month: 'short', day: 'numeric', timeZone: 'UTC' } ); }
	function niceMax( v ) {
		var p = Math.pow( 10, Math.floor( Math.log10( v ) ) ), m = v / p;
		return ( m <= 1 ? 1 : ( m <= 2 ? 2 : ( m <= 5 ? 5 : 10 ) ) ) * p;
	}
	function icon( name ) {
		var s = el( 'span', 'dvx-ud-ico' );
		s.setAttribute( 'aria-hidden', 'true' );
		s.textContent = { left: '‹', right: '›', close: '✕', plus: '+' }[ name ] || '';
		return s;
	}

	/** Redraw a drawing function whenever its container changes width. */
	function responsive( host, draw ) {
		var last = 0, timer = null;
		var run = function () {
			var w = Math.floor( host.clientWidth );
			if ( w > 0 && w !== last ) { last = w; draw( w ); }
		};
		if ( window.ResizeObserver ) {
			var ro = new ResizeObserver( function () { window.clearTimeout( timer ); timer = window.setTimeout( run, 60 ); } );
			ro.observe( host );
		} else {
			window.addEventListener( 'resize', run );
		}
		window.setTimeout( run, 0 );
	}

	// ── the app ────────────────────────────────────────────────────────────────
	function App( root, data ) {
		this.root = root;
		this.d = data;
		this.t = data.i18n || {};
		this.multi = Object.keys( data.plugins ).length > 1;
		this.editing = false;
		this.layout = data.layout && typeof data.layout === 'object' ? data.layout : {};
		this.wstate = {};
		try { this.wstate = JSON.parse( window.localStorage.getItem( 'davixUsage:' + data.context + ':ws' ) || '{}' ) || {}; } catch ( e ) { this.wstate = {}; }
		this.exportMode = !! data.exportMode;
		this.registry = this.makeRegistry();
		this.applyDefaults();
		this.build();
	}

	/** The filters of one widget (period, metric, group, chart type, plugins), remembered in the browser. */
	App.prototype.stateOf = function ( id ) {
		var s = this.wstate[ id ];
		if ( ! s || typeof s !== 'object' ) { s = this.wstate[ id ] = {}; }
		if ( ! s.period ) { s.period = 'month'; }
		if ( ! s.metric ) { s.metric = 'cost'; }
		if ( ! s.group ) { s.group = this.multi ? 'plugin' : 'feature'; }
		if ( ! this.multi && s.group === 'plugin' ) { s.group = 'feature'; }
		if ( ! s.chart ) { s.chart = 'columns'; }
		if ( ! s.off ) { s.off = {}; }
		return s;
	};
	App.prototype.saveStates = function () {
		try { window.localStorage.setItem( 'davixUsage:' + this.d.context + ':ws', JSON.stringify( this.wstate ) ); } catch ( e ) { /* storage may be blocked */ }
	};

	// ── AI usage data helpers (all take the widget's own filters) ─────────────
	App.prototype.rangeOf = function ( st ) {
		var today = this.d.today, p = st.period, from = today, to = today, ps = this.d.period.start.slice( 0, 10 );
		if ( p === '7' ) { from = addDays( today, -6 ); }
		else if ( p === '30' ) { from = addDays( today, -29 ); }
		else if ( p === '90' ) { from = addDays( today, -89 ); }
		else if ( p === 'month' ) { from = ps; }
		else if ( p === 'last' ) {
			to = addDays( ps, -1 );
			var d = parse( ps ); d.setUTCMonth( d.getUTCMonth() - 1 ); from = ymd( d );
		}
		return { from: from, to: to, days: diffDays( from, to ) + 1 };
	};
	App.prototype.rowsIn = function ( r, off ) {
		return this.d.rows.filter( function ( x ) { return x[ 0 ] >= r.from && x[ 0 ] <= r.to && ! ( off && off[ x[ 1 ] ] ); } );
	};
	App.prototype.valOf = function ( st, x ) { return st.metric === 'cost' ? x[ 8 ] : ( st.metric === 'tokens' ? x[ 5 ] + x[ 6 ] : x[ 7 ] ); };
	App.prototype.keyOf = function ( st, x, group ) {
		group = group || st.group;
		return group === 'plugin' ? x[ 1 ] : ( group === 'feature' ? x[ 2 ] : ( group === 'model' ? ( x[ 3 ] || '?' ) : ( x[ 4 ] || '?' ) ) );
	};
	App.prototype.labelOf = function ( key, group ) { return ( group === 'plugin' && this.d.plugins[ key ] ) ? this.d.plugins[ key ].short : key; };
	App.prototype.totals = function ( rows ) {
		var t = { cost: 0, pt: 0, ct: 0, n: 0, unpriced: 0 };
		rows.forEach( function ( x ) { t.pt += x[ 5 ]; t.ct += x[ 6 ]; t.n += x[ 7 ]; t.cost += x[ 8 ]; t.unpriced += x[ 9 ]; } );
		return t;
	};
	App.prototype.colorFor = function ( key, i, group ) {
		if ( group === 'plugin' && this.d.plugins[ key ] ) { return this.d.plugins[ key ].color; }
		return key === 'Other' ? '#64748b' : PALETTE[ i % PALETTE.length ];
	};
	/** Everything a widget needs for its own filters. */
	App.prototype.ctxFor = function ( st ) {
		var r = this.rangeOf( st ), prev = { from: addDays( r.from, -r.days ), to: addDays( r.from, -1 ), days: r.days };
		var rows = this.rowsIn( r, st.off );
		return { st: st, r: r, rows: rows, tot: this.totals( rows ), ptot: this.totals( this.rowsIn( prev, st.off ) ), lim: this.d.limits.length ? this.d.limits[ 0 ] : null };
	};
	App.prototype.dailySeries = function ( c, fn ) {
		var by = {}, days = [], i;
		c.rows.forEach( function ( x ) { by[ x[ 0 ] ] = ( by[ x[ 0 ] ] || 0 ) + fn( x ); } );
		for ( i = 0; i < c.r.days; i++ ) { days.push( addDays( c.r.from, i ) ); }
		return { days: days, values: days.map( function ( d ) { return by[ d ] || 0; } ) };
	};

	// ── widget registry ────────────────────────────────────────────────────────
	/*
	 * id, group, title, cols (allowed widths), rows (compact height, tall height), def (default width), hidden (off by default),
	 * filters (the filters the widget offers when it is tall), fill( body, ctx, size, state ).
	 */
	App.prototype.makeRegistry = function () {
		var self = this, t = this.t, list = [];
		var add = function ( w ) { w.def = w.def || 1; w.cols = w.cols || [ 1, 2 ]; w.rows = w.rows || [ 2 ]; list.push( w ); };
		var ai = function ( id, title, o, fill ) {
			o = o || {};
			add( { id: 'ai-' + id, group: 'ai', title: title, cols: o.cols, rows: o.rows, def: o.def, filters: o.filters || [], hidden: !! o.hidden || !! self.d.aiHidden, fill: fill, cls: 'ai' } );
		};

		var statFill = function ( kind ) {
			return function ( body, c, sz ) {
				var lim = c.lim && c.lim.limit > 0 && c.st.period === 'month' ? c.lim : null, dd, big, sub, series, projected = 0, mk = 'cost', fn;
				if ( kind === 'spend' ) {
					big = money( c.tot.cost ); dd = self.delta( c.tot.cost, c.ptot.cost );
					sub = lim ? t.of + ' ' + money( lim.limit ) + ' · ' + Math.min( 100, Math.round( lim.spent / lim.limit * 100 ) ) + '% ' + t.used : money( c.r.days ? c.tot.cost / c.r.days : 0 ) + ' ' + t.perday;
					fn = function ( x ) { return x[ 8 ]; };
				} else if ( kind === 'tokens' ) {
					mk = 'tokens'; big = compact( c.tot.pt + c.tot.ct ); dd = self.delta( c.tot.pt + c.tot.ct, c.ptot.pt + c.ptot.ct );
					sub = t.input + ' ' + compact( c.tot.pt ) + ' · ' + t.output + ' ' + compact( c.tot.ct );
					fn = function ( x ) { return x[ 5 ] + x[ 6 ]; };
				} else if ( kind === 'requests' ) {
					mk = 'requests'; big = compact( c.tot.n ); dd = self.delta( c.tot.n, c.ptot.n );
					sub = ( c.r.days ? compact( Math.round( c.tot.n / c.r.days ) ) : '0' ) + ' ' + t.perday;
					fn = function ( x ) { return x[ 7 ]; };
				} else {
					var per = self.d.period;
					projected = c.st.period === 'month' ? c.tot.cost / Math.max( 1, per.elapsed ) * per.days : ( c.r.days ? c.tot.cost / c.r.days * 30 : 0 );
					big = money( projected ); dd = null; sub = '';
					fn = function ( x ) { return x[ 8 ]; };
				}
				series = self.dailySeries( c, fn );
				var main = el( 'div', 'dvx-ud-hero-main' );
				self.bigStat( main, big, dd, sub );
				if ( kind === 'spend' && lim ) { main.appendChild( self.meter( lim.spent / lim.limit, lim.level, lim.color ) ); }
				if ( kind === 'tokens' ) { main.appendChild( self.splitBar( c.tot.pt, c.tot.ct ) ); }
				if ( kind === 'projected' ) {
					var over = lim && lim.limit > 0 && c.st.period === 'month' ? projected > lim.limit : null;
					main.appendChild( over === null ? el( 'span', 'dvx-ud-tag', t.nolimit ) : el( 'span', 'dvx-ud-tag dvx-ud-tag--' + ( over ? 'bad' : 'good' ), over ? t.overbudget : t.ontrack ) );
					if ( lim ) {
						var left = Math.max( 0, lim.limit - c.tot.cost ), pace = c.tot.cost / Math.max( 1, self.d.period.elapsed );
						main.appendChild( el( 'div', 'dvx-ud-stat-sub', money( left ) + ' ' + t.left + ' · ' + ( pace > 0 ? Math.floor( left / pace ) + ' ' + t.daysatpace : t.nospend ) ) );
					}
				}
				var vals = series.values;
				if ( kind === 'projected' ) { var acc = 0; vals = vals.map( function ( v ) { acc += v; return acc; } ); }
				var cname = kind === 'tokens' ? t.tokens : ( kind === 'requests' ? t.requests : t.cost ), cfmt = kind === 'spend' || kind === 'projected' ? money : compact;
				var groups = self.multi ? [ [ 'plugin', t.plugins ], [ 'model', t.model ], [ 'feature', t.feature ] ] : [ [ 'feature', t.feature ], [ 'model', t.model ], [ 'provider', t.provider ] ];
				var chart = function ( h ) {
					var host = el( 'div', 'dvx-ud-chartwrap' );
					self.drawSeries( host, { labels: series.days.map( dayLabel ), series: [ { name: cname, color: '#4da3ff', values: vals } ], mode: kind === 'projected' ? 'line' : 'stack', fmt: cfmt, h: h } );
					return host;
				};
				if ( ! sz.wide && ! sz.tall ) {
					// 1 × 1: the number, and its trend underneath.
					body.appendChild( main );
					if ( vals.length > 1 ) { body.appendChild( self.spark( vals, true ) ); }
				} else if ( sz.wide && ! sz.tall ) {
					// 2 × 1: the number and its trend, beside the biggest contributors.
					var hero = el( 'div', 'dvx-ud-hero' ), side = el( 'div', 'dvx-ud-hero-side' );
					main.appendChild( self.spark( vals, true ) ); hero.appendChild( main );
					self.topBreakdownBy( side, c, mk, 5, groups[ 0 ][ 0 ], groups[ 0 ][ 1 ] ); hero.appendChild( side );
					body.appendChild( hero );
				} else if ( ! sz.wide ) {
					// 1 × 2: the number, the chart, then who it comes from in two ways.
					body.appendChild( main ); body.appendChild( chart( 150 ) );
					self.topBreakdownBy( body, c, mk, 4, groups[ 0 ][ 0 ], groups[ 0 ][ 1 ] );
					self.topBreakdownBy( body, c, mk, 4, groups[ 1 ][ 0 ], groups[ 1 ][ 1 ] );
				} else {
					// 2 × 2: number, chart and summary on one side; three breakdowns on the other.
					var grid = el( 'div', 'dvx-ud-cols2' ), l = el( 'div', 'dvx-ud-col' ), r = el( 'div', 'dvx-ud-col' );
					l.appendChild( main ); l.appendChild( chart( 190 ) ); self.statFacts( l, c, mk, series ); self.weekdayMini( l, c, mk );
					groups.forEach( function ( g ) { self.topBreakdownBy( r, c, mk, 5, g[ 0 ], g[ 1 ] ); } );
					grid.appendChild( l ); grid.appendChild( r ); body.appendChild( grid );
				}
			};
		};
		if ( this.d.ai !== false ) {
		ai( 'spend', t.spend, { rows: [ 2, 5 ], filters: [ 'period' ] }, statFill( 'spend' ) );
		ai( 'tokens', t.tokens, { rows: [ 2, 5 ], filters: [ 'period' ] }, statFill( 'tokens' ) );
		ai( 'requests', t.requests, { rows: [ 2, 5 ], filters: [ 'period' ] }, statFill( 'requests' ) );
		ai( 'projected', t.projected, { rows: [ 2, 5 ], filters: [ 'period' ] }, statFill( 'projected' ) );
		ai( 'chart', t.chart, { def: 2, rows: [ 4, 7 ], filters: [ 'period', 'metric', 'group', 'chart', 'plugins' ] }, function ( body, c, sz ) { self.fillChart( body, c, sz ); } );
		ai( 'plugins', this.multi ? t.plugins : t.feature, { rows: [ 3, 6 ], filters: [ 'period', 'metric' ] }, function ( body, c, sz ) { self.fillLeader( body, c, sz ); } );
		ai( 'budgetleft', t.budgetleft, { rows: [ 2, 4 ] }, function ( body, c, sz ) { self.fillBudgetLeft( body, sz ); } );
		ai( 'budgets', t.budgets, { rows: [ 3, 5 ] }, function ( body ) { self.fillBudgets( body ); } );
		ai( 'models', t.topmodels, { rows: [ 3, 6 ], filters: [ 'period', 'metric' ] }, function ( body, c, sz ) { self.fillModels( body, c, sz ); } );
		ai( 'providers', t.providers, { rows: [ 3, 6 ], filters: [ 'period', 'metric' ], hidden: true }, function ( body, c, sz ) { self.fillProviders( body, c, sz ); } );
		ai( 'weekday', t.weekday, { rows: [ 3, 5 ], filters: [ 'period', 'metric' ], hidden: true }, function ( body, c, sz ) { self.fillWeekday( body, c, sz ); } );
		ai( 'recent', t.recent, { rows: [ 3, 6 ] }, function ( body, c, sz ) { self.fillRecent( body, sz ); } );
		ai( 'efficiency', t.efficiency, { rows: [ 2, 4 ], filters: [ 'period' ], hidden: true }, function ( body, c ) { self.fillEfficiency( body, c ); } );
		}

		// Plugin and site widgets from each model.
		Object.keys( this.d.models || {} ).forEach( function ( key ) {
			var pm = self.d.models[ key ], m = pm.model || {}, p = { label: pm.label, color: pm.color }, off = !! pm.hidden;
			var pw = function ( id, title, o, fill ) {
				o = o || {};
				add( { id: key + '-' + id, group: key, title: title, desc: o.desc, cols: o.cols, rows: o.rows, def: o.def, filters: [], hidden: !! o.hidden || off, fill: fill, cls: 'plugin', plugin: p } );
			};
			if ( m.setup ) { pw( 'setup', t.setupnow || p.label, { rows: [ 2 ] }, function ( body ) { self.fillSetup( body, m.setup ); } ); }
			if ( m.kpis && m.kpis.length ) {
				pw( 'kpis', ( t.glance || '%s' ).replace( '%s', p.label ), { rows: [ 2, 4 ], def: ( ! self.multi && m.kpis.length > 2 ) ? 2 : 1 }, function ( body, c, sz ) { self.fillKpis( body, m.kpis, sz, m ); } );
			}
			if ( m.gauge ) { pw( 'gauge', m.gauge.label || p.label, { rows: [ 2, 4 ], hidden: self.multi }, function ( body, c, sz ) { var hero = el( 'div', 'dvx-ud-hero' ), main = el( 'div', 'dvx-ud-hero-main' ), side = el( 'div', 'dvx-ud-hero-side' ), more = false; self.fillGauge( main, m.gauge ); hero.appendChild( main ); if ( ( sz.wide || sz.tall ) && m.facts && m.facts.length ) { self.fillFacts( side, m.facts ); more = true; } if ( sz.tall && m.attention && m.attention.length ) { side.appendChild( el( 'div', 'dvx-ud-w-sub', t.attention ) ); self.fillAttention( side, m.attention, { tall: true } ); more = true; } if ( more ) { hero.appendChild( side ); } body.appendChild( hero ); } ); }
			if ( m.attention && m.attention.length ) {
				pw( 'attention', t.attention, { rows: [ 2, 4 ], hidden: self.multi }, function ( body, c, sz ) { self.fillAttention( body, m.attention, sz ); } );
			}
			if ( m.chart && m.chart.labels && m.chart.labels.length ) {
				pw( 'chart', m.chart.title || p.label, { def: 2, rows: [ 4, 7 ], hidden: true }, function ( body, c, sz ) { self.fillPluginChart( body, m.chart, sz ); } );
			}
			( m.summaries || [] ).concat( m.summary ? [ m.summary ] : [] ).forEach( function ( sm, i ) {
				if ( sm && sm.items && sm.items.length ) { pw( 'summary' + ( sm.id ? '-' + sm.id : ( i ? '-' + i : '' ) ), sm.title || p.label, { rows: [ 2, 3 ], hidden: !! sm.hidden, desc: sm.desc }, function ( body, c, sz ) { self.fillSummary( body, sm, sz ); } ); }
			} );
			if ( m.map && m.map.countries ) {
				pw( 'map', m.map.title || p.label, { def: 2, rows: [ 4, 7 ], desc: m.map.desc }, function ( body, c, sz ) { self.fillMap( body, m.map, sz ); } );
			}
			( m.lists || [] ).forEach( function ( ls ) {
				pw( 'list-' + ls.id, ls.title, { rows: [ 2, 3 ], hidden: !! ls.hidden, desc: ls.desc }, function ( body, c, sz ) { self.fillList( body, ls, sz ); } );
			} );
			if ( m.actions && m.actions.length ) { pw( 'actions', t.shortcuts, { rows: [ 2 ] }, function ( body ) { self.fillActions( body, m.actions ); } ); }
			if ( m.code && m.code.code ) { pw( 'code', m.code.title || p.label, { def: 2, rows: [ 2, 3 ], hidden: true }, function ( body, c, sz ) { self.fillCode( body, m.code, sz ); } ); }
			if ( m.facts && m.facts.length ) { pw( 'facts', t.status, { rows: [ 2, 4 ], hidden: true }, function ( body ) { self.fillFacts( body, m.facts ); } ); }
		} );
		var D = t.desc || {};
			list.forEach( function ( w ) {
				if ( w.desc ) { return; }
				var role = w.cls === 'plugin' ? w.id.split( '-' ).slice( 1 ).join( '-' ) : w.id;
				w.desc = D[ role ] || D[ role.split( '-' )[ 0 ] ] || '';
			} );
			return list;
		};

	/**
	 * The default dashboard of each plugin: which widgets, in which order, at which width and height. Anything not listed is off
	 * (the person can add it). In the Engine the plugin widgets follow the plugins that are installed with it.
	 */
	App.prototype.defaultSpec = function () {
		var keys = Object.keys( this.d.models || {} ), ctx = this.d.context, spec = [];
		var add = function ( id, cols, tall ) { spec.push( [ id, cols, !! tall ] ); };
		if ( this.multi ) {
			add( 'ai-spend', 1 ); add( 'ai-budgetleft', 1 ); add( 'ai-chart', 2, true ); add( 'ai-plugins', 1, true ); add( 'ai-budgets', 1 );
			var pref = [ 'engine', 'autoreply', 'creator', 'forms', 'davix_seo', 'davix_snippets' ];
			pref.filter( function ( k ) { return keys.indexOf( k ) > -1; } ).forEach( function ( k ) { add( k + '-kpis', 1 ); } );
			add( 'ai-models', 1 ); add( 'ai-recent', 1 );
			return spec;
		}
		var w = function ( id, cols, tall ) { add( ctx + '-' + id, cols, tall ); };
		switch ( ctx ) {
			case 'davix_seo':
				w( 'gauge', 1 ); w( 'kpis', 1 ); w( 'attention', 2 ); w( 'summary-scores', 1 ); w( 'summary-ai', 1 ); w( 'list-audits', 1 ); w( 'list-improve', 1 ); w( 'list-e404', 2 ); w( 'summary-google', 1 ); w( 'facts', 1 ); w( 'actions', 2 );
				break;
			case 'pwa': w( 'kpis', 2 ); w( 'gauge', 2, true ); w( 'chart', 2 ); break;
			case 'speed': w( 'kpis', 2 ); w( 'gauge', 1 ); w( 'actions', 1 ); w( 'attention', 1 ); w( 'facts', 1 ); break;
			case 'vault': w( 'kpis', 2 ); w( 'attention', 1 ); w( 'facts', 1 ); w( 'chart', 2 ); break;
			case 'h2i': w( 'setup', 2 ); w( 'kpis', 2 ); w( 'chart', 2 ); w( 'attention', 1 ); w( 'facts', 1 ); break;
			case 'detective': w( 'kpis', 2 ); w( 'gauge', 1 ); w( 'attention', 1 ); w( 'summary', 1 ); w( 'facts', 1 ); w( 'chart', 2 ); w( 'actions', 2 ); break;
			case 'analytics': w( 'kpis', 2 ); w( 'chart', 2 ); w( 'map', 2, true ); w( 'list-pages', 1 ); w( 'list-sources', 1 ); w( 'list-goals', 1 ); w( 'list-events', 1 ); w( 'list-changes', 1 ); w( 'summary', 1 ); w( 'attention', 1 ); w( 'facts', 1 ); w( 'actions', 2 ); break;
			default:
				w( 'setup', 2 ); w( 'kpis', 2 ); add( 'ai-spend', 1 ); add( 'ai-budgetleft', 1 ); add( 'ai-chart', 2, true ); w( 'attention', 1 ); w( 'facts', 1 ); add( 'ai-plugins', 1 ); add( 'ai-models', 1 ); add( 'ai-recent', 2 );
		}
		return spec;
	};
	App.prototype.applyDefaults = function () {
		var spec = this.defaultSpec(), reg = {}, pos = {}, order = [];
		this.registry.forEach( function ( w ) { reg[ w.id ] = w; } );
		spec.forEach( function ( x ) {
			var w = reg[ x[ 0 ] ];
			if ( ! w || pos[ x[ 0 ] ] !== undefined ) { return; }
			pos[ x[ 0 ] ] = order.length; order.push( w.id );
			w.hidden = false;
			if ( w.cols.indexOf( x[ 1 ] ) > -1 ) { w.def = x[ 1 ]; }
			w.defRows = x[ 2 ] && w.rows.length > 1 ? w.rows[ w.rows.length - 1 ] : w.rows[ 0 ];
		} );
		if ( ! order.length ) { return; }
		this.registry.forEach( function ( w ) { if ( pos[ w.id ] === undefined ) { w.hidden = true; } } );
		this.defOrder = order;
	};

	/** The widgets in order, with their current size and visibility. */
	App.prototype.effective = function () {
		var L = this.layout, order = Array.isArray( L.order ) ? L.order : [], hidden = Array.isArray( L.hidden ) ? L.hidden : [], seen = Array.isArray( L.seen ) ? L.seen : [], cols = L.sizes || {}, rowsMap = L.rows || {}, sidesMap = L.sides || {}, colorsMap = L.colors || {};
		var reg = {}, defaults = [];
		this.registry.forEach( function ( w ) { reg[ w.id ] = w; defaults.push( w ); } );
		var plugFirst = ! this.multi; // Stand-alone: the plugin's own widgets first; Engine: AI usage first.
		if ( this.defOrder && this.defOrder.length ) {
			var dord = this.defOrder;
			defaults = dord.map( function ( id ) { return reg[ id ]; } ).concat( defaults.filter( function ( w ) { return dord.indexOf( w.id ) < 0; } ) );
		} else {
			defaults.sort( function ( a, b ) { return ( ( a.cls === 'plugin' ) === plugFirst ? 0 : 1 ) - ( ( b.cls === 'plugin' ) === plugFirst ? 0 : 1 ); } );
		}
		var ids = [];
		order.forEach( function ( id ) { if ( reg[ id ] && ids.indexOf( id ) < 0 ) { ids.push( id ); } } );
		defaults.forEach( function ( w ) { if ( ids.indexOf( w.id ) < 0 ) { ids.push( w.id ); } } );
		return ids.map( function ( id ) {
			var w = reg[ id ], c = cols[ id ] === 1 || cols[ id ] === 2 ? cols[ id ] : w.def;
			if ( w.cols.indexOf( c ) < 0 ) { c = w.cols[ 0 ]; }
			var r = parseInt( rowsMap[ id ], 10 );
			if ( w.rows.indexOf( r ) < 0 ) { r = w.defRows || w.rows[ 0 ]; }
			var sd = parseInt( sidesMap[ id ], 10 );
			return { w: w, hidden: hidden.indexOf( id ) > -1 || ( seen.indexOf( id ) < 0 && w.hidden ), cols: c, side: c === 1 && ( sd === 1 || sd === 2 ) ? sd : 0, color: typeof colorsMap[ id ] === 'string' && /^#[0-9a-f]{6}$/i.test( colorsMap[ id ] ) ? colorsMap[ id ].toLowerCase() : '', rows: r, tall: w.rows.length > 1 && r === w.rows[ w.rows.length - 1 ] };
		} );
	};

	App.prototype.snapshot = function () {
		var L = { order: [], hidden: [], seen: [], sizes: {}, rows: {}, sides: {}, colors: {}, palette: Array.isArray( this.layout.palette ) ? this.layout.palette.slice() : [] };
		this.effective().forEach( function ( e ) {
			L.order.push( e.w.id ); L.seen.push( e.w.id );
			if ( e.hidden ) { L.hidden.push( e.w.id ); }
			if ( e.cols !== e.w.def ) { L.sizes[ e.w.id ] = e.cols; }
			if ( e.rows !== ( e.w.defRows || e.w.rows[ 0 ] ) ) { L.rows[ e.w.id ] = e.rows; }
			if ( e.side ) { L.sides[ e.w.id ] = e.side; }
			if ( e.color ) { L.colors[ e.w.id ] = e.color; }
		} );
		return L;
	};
	App.prototype.persist = function () {
		var self = this;
		if ( ! this.d.ajax || this.editing || this.exportMode ) { return; }
		window.clearTimeout( this._save );
		this._save = window.setTimeout( function () {
			var body = new URLSearchParams();
			body.set( 'action', self.d.ajax.action ); body.set( '_ajax_nonce', self.d.ajax.nonce ); body.set( 'context', self.d.context ); body.set( 'layout', JSON.stringify( self.layout ) );
			window.fetch( self.d.ajax.url, { method: 'POST', credentials: 'same-origin', body: body } ).catch( function () { /* keep working offline */ } );
		}, 400 );
	};
	App.prototype.mutate = function ( id, fn ) {
		var L = this.snapshot();
		fn( L, id );
		this.layout = L;
		this.persist();
		this.build();
	};

	// ── page ───────────────────────────────────────────────────────────────────
	App.prototype.build = function () {
		var self = this, t = this.t;
		this.root.textContent = '';
		var bar = el( 'div', 'dvx-ud-toolbar' );
		var btn = function ( label, cls, fn, title ) {
			var b = el( 'button', 'dvx-ud-btn' + ( cls ? ' ' + cls : '' ), label ); b.type = 'button'; if ( title ) { b.title = title; }
			b.addEventListener( 'click', fn ); bar.appendChild( b ); return b;
		};
		if ( ! this.editing ) {
			if ( t.hint ) { bar.appendChild( el( 'p', 'dvx-ud-hint', t.hint ) ); }
			btn( t.customize, '', function () { self.backup = JSON.stringify( self.layout ); self.editing = true; self.build(); } );
		} else {
			// Nothing is kept until Save; Export reports what is on the screen now; Cancel (last, apart from Save) puts the dashboard back as it was.
			btn( t.save, 'is-on', function () { self.editing = false; self.persist(); self.build(); } );
			var pdf = btn( t.export, 'dvx-ud-btn--export', function () { self.exportReport(); }, t.exporthint ); pdf.insertBefore( ( function () {
				var ns = 'http://www.w3.org/2000/svg', svg = document.createElementNS( ns, 'svg' );
				svg.setAttribute( 'viewBox', '0 0 24 24' ); svg.setAttribute( 'width', '16' ); svg.setAttribute( 'height', '16' ); svg.setAttribute( 'fill', 'none' ); svg.setAttribute( 'stroke', 'currentColor' );
				svg.setAttribute( 'stroke-width', '1.7' ); svg.setAttribute( 'stroke-linecap', 'round' ); svg.setAttribute( 'stroke-linejoin', 'round' ); svg.setAttribute( 'aria-hidden', 'true' ); svg.setAttribute( 'class', 'dvx-ud-pdf' );
				[ 'M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z', 'M14 3v5h5', 'M9 13h6', 'M9 17h4' ].forEach( function ( d ) { var p = document.createElementNS( ns, 'path' ); p.setAttribute( 'd', d ); svg.appendChild( p ); } );
				return svg;
			}() ), pdf.firstChild );
			btn( t.usedefault, '', function () { self.layout = {}; self.build(); } );
			btn( t.cancel, 'dvx-ud-btn--cancel', function () { try { self.layout = JSON.parse( self.backup || '{}' ) || {}; } catch ( e ) { self.layout = {}; } self.editing = false; self.build(); } );
		}
		this.root.appendChild( bar );

		var eff = this.effective(), grid = el( 'div', 'dvx-ud-wgrid' + ( this.editing ? ' is-editing' : '' ) );
		var shown = eff.filter( function ( e ) { return ! e.hidden; } );
		shown.forEach( function ( e, i ) { grid.appendChild( self.frame( e, i, shown.length ) ); } );
		if ( this.editing && eff.some( function ( e ) { return e.hidden; } ) ) { grid.appendChild( this.addTile( eff ) ); }
		if ( ! shown.length && ! this.editing ) { grid.appendChild( el( 'p', 'dvx-ud-empty', t.nowidgets ) ); }
		this.root.appendChild( grid );
		this.masonry( grid );
	};

	/**
	 * Pack the widgets like bricks: each one takes as many small rows as its height needs, so a short widget never leaves a gap
	 * under it and the next widget can move up into any free space in either column.
	 */
	App.prototype.masonry = function ( grid ) {
		var UNIT = 8, GAP = 16;
		var fit = function ( n ) { n.style.gridRowEnd = 'span ' + Math.max( 1, Math.ceil( ( n.getBoundingClientRect().height + GAP ) / UNIT ) ); };
		var kids = [].slice.call( grid.children );
		kids.forEach( fit );
		if ( ! window.ResizeObserver ) { return; }
		if ( this._ro ) { this._ro.disconnect(); }
		var queued = false, self = this;
		this._ro = new ResizeObserver( function () {
			if ( queued ) { return; }
			queued = true;
			window.requestAnimationFrame( function () { queued = false; [].slice.call( grid.children ).forEach( fit ); } );
		} );
		kids.forEach( function ( n ) { self._ro.observe( n ); } );
	};

	/** A drop-down with the brand menu (never the browser's own list). options: [[value, label]]. */
	function brandSelect( options, value, onPick, cls ) {
		var wrap = el( 'div', 'dvx-ud-dd' + ( cls ? ' ' + cls : '' ) ), btn = el( 'button', 'dvx-ud-dd-btn' ), lab = el( 'span', 'dvx-ud-dd-label' ), menu = el( 'ul', 'dvx-ud-dd-menu' );
		btn.type = 'button'; btn.setAttribute( 'aria-haspopup', 'listbox' ); btn.setAttribute( 'aria-expanded', 'false' );
		menu.setAttribute( 'role', 'listbox' ); menu.hidden = true;
		var current = value;
		var close = function () { menu.hidden = true; btn.setAttribute( 'aria-expanded', 'false' ); document.removeEventListener( 'mousedown', out, true ); document.removeEventListener( 'keydown', key, true ); window.removeEventListener( 'scroll', close, true ); };
		var out = function ( e ) { if ( ! wrap.contains( e.target ) ) { close(); } };
		var key = function ( e ) { if ( e.key === 'Escape' ) { e.stopPropagation(); close(); btn.focus(); } };
		options.forEach( function ( o ) {
			var li = el( 'li', 'dvx-ud-dd-opt' + ( o[ 0 ] === value ? ' is-on' : '' ), o[ 1 ] ); li.setAttribute( 'role', 'option' ); li.tabIndex = -1;
			if ( o[ 0 ] === value ) { lab.textContent = o[ 1 ]; }
			var pick = function () { current = o[ 0 ]; close(); onPick( o[ 0 ] ); };
			li.addEventListener( 'click', pick );
			li.addEventListener( 'keydown', function ( e ) { if ( e.key === 'Enter' || e.key === ' ' ) { e.preventDefault(); pick(); } else if ( e.key === 'ArrowDown' && li.nextSibling ) { e.preventDefault(); li.nextSibling.focus(); } else if ( e.key === 'ArrowUp' && li.previousSibling ) { e.preventDefault(); li.previousSibling.focus(); } } );
			menu.appendChild( li );
		} );
		if ( ! lab.textContent && options.length ) { lab.textContent = options[ 0 ][ 1 ]; }
		btn.appendChild( lab ); btn.appendChild( el( 'span', 'dvx-ud-dd-caret' ) );
		btn.addEventListener( 'click', function () {
			if ( ! menu.hidden ) { close(); return; }
			menu.hidden = false; btn.setAttribute( 'aria-expanded', 'true' );
			ubPlace( menu, btn );
			document.addEventListener( 'mousedown', out, true ); document.addEventListener( 'keydown', key, true ); window.addEventListener( 'scroll', close, true );
			( menu.querySelector( '.is-on' ) || menu.firstChild ).focus();
		} );
		wrap.appendChild( btn ); wrap.appendChild( menu );
		return wrap;
	}

	App.prototype.segOf = function ( st, name, options, onPick ) {
		var box = el( 'div', 'dvx-ud-segset' ), wrap = el( 'div', 'dvx-ud-seg dvx-ud-seg--sm' );
		wrap.setAttribute( 'role', 'group' );
		options.forEach( function ( o ) {
			var b = el( 'button', 'dvx-ud-seg-btn', o[ 1 ] );
			b.type = 'button';
			b.setAttribute( 'aria-pressed', st[ name ] === o[ 0 ] ? 'true' : 'false' );
			b.addEventListener( 'click', function () { st[ name ] = o[ 0 ]; onPick(); } );
			wrap.appendChild( b );
		} );
		box.appendChild( wrap );
		// A long row of choices does not fit a narrow widget: it becomes a drop-down there.
		if ( options.length > 3 ) {
			var sel = brandSelect( options, st[ name ], function ( v ) { st[ name ] = v; onPick(); }, 'dvx-ud-sel-dd' );
			box.appendChild( sel );
			box.classList.add( 'has-sel' );
		}
		return box;
	};

	/** The widget's own filters (only for a tall widget). */
	App.prototype.filterBar = function ( w, st, refresh ) {
		var self = this, t = this.t, bar = el( 'div', 'dvx-ud-w-filters' ), f = w.filters, done = function () { self.saveStates(); refresh(); };
		if ( f.indexOf( 'period' ) > -1 ) { bar.appendChild( this.segOf( st, 'period', [ [ 'today', t.today ], [ '7', t.d7 ], [ '30', t.d30 ], [ 'month', t.thismonth ], [ 'last', t.lastmonth ], [ '90', t.d90 ] ], done ) ); }
		if ( f.indexOf( 'metric' ) > -1 ) { bar.appendChild( this.segOf( st, 'metric', [ [ 'cost', t.cost ], [ 'tokens', t.tokens ], [ 'requests', t.requests ] ], done ) ); }
		if ( f.indexOf( 'group' ) > -1 ) {
			var groups = this.multi ? [ [ 'plugin', t.plugin ] ] : [];
			bar.appendChild( this.segOf( st, 'group', groups.concat( [ [ 'feature', t.feature ], [ 'model', t.model ], [ 'provider', t.provider ] ] ), done ) );
		}
		if ( f.indexOf( 'chart' ) > -1 ) { bar.appendChild( this.segOf( st, 'chart', [ [ 'columns', t.columns ], [ 'line', t.line ], [ 'share', t.share ] ], done ) ); }
		if ( f.indexOf( 'plugins' ) > -1 && this.multi ) {
			var chips = el( 'div', 'dvx-ud-chips' );
			Object.keys( this.d.plugins ).forEach( function ( key ) {
				var p = self.d.plugins[ key ], b = el( 'button', 'dvx-ud-chip' );
				b.type = 'button';
				b.setAttribute( 'aria-pressed', st.off[ key ] ? 'false' : 'true' );
				var dot = el( 'span', 'dvx-ud-dot' ); dot.style.background = p.color;
				b.appendChild( dot ); b.appendChild( document.createTextNode( p.short ) );
				b.addEventListener( 'click', function () { st.off[ key ] = ! st.off[ key ]; done(); } );
				chips.appendChild( b );
			} );
			bar.appendChild( chips );
		}
		return bar;
	};

	App.prototype.frame = function ( e, index, count ) {
		var self = this, t = this.t, w = e.w, sz = { cols: e.cols, rows: e.rows, tall: e.tall, wide: e.cols === 2 };
		var f = el( 'section', 'dvx-ud-w dvx-ud-w--' + e.cols + ' dvx-ud-w--' + w.cls + ( e.tall ? ' is-tall' : '' ) );
		f.setAttribute( 'data-widget', w.id );
		f.style.setProperty( '--r', String( e.rows ) );
		f.style.setProperty( '--wcu', e.color || this.defaultColor() );
		f.style.gridColumn = e.cols === 1 && e.side ? String( e.side ) : '';
		var head = el( 'header', 'dvx-ud-w-head' ), title = el( 'h3', 'dvx-ud-w-title' );
		if ( w.plugin ) {
			var dot = el( 'span', 'dvx-ud-dot' ); dot.style.background = w.plugin.color; title.appendChild( dot );
			title.appendChild( document.createTextNode( ( w.plugin.label === w.title || w.title.indexOf( w.plugin.label ) === 0 ) ? w.title : w.plugin.label + ' · ' + w.title ) );
		} else {
			title.textContent = w.title;
		}
		if ( w.desc ) {
			// What the widget shows, in plain words: the same help mark as everywhere else in Davix (the shared hints script opens it).
			var info = el( 'span', 'davix-hint' ); info.setAttribute( 'role', 'button' ); info.tabIndex = 0;
			info.setAttribute( 'data-dvx-keep', '1' ); info.setAttribute( 'data-hint-body', w.desc ); info.setAttribute( 'data-dvx-from', 'registry' ); info.setAttribute( 'data-hint-title', w.title );
			info.setAttribute( 'aria-label', 'Help: ' + w.title ); info.setAttribute( 'aria-haspopup', 'dialog' );
			var ico = svg( 'svg', { viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': '2.4', 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'aria-hidden': 'true' } );
			ico.appendChild( svg( 'path', { d: 'M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2.6-3 4.4' } ) ); ico.appendChild( svg( 'path', { d: 'M12 17.6h.01' } ) );
			info.appendChild( ico ); title.appendChild( info );
		}
		head.appendChild( title );
		if ( this.editing ) {
			var ctl = el( 'div', 'dvx-ud-w-ctl' );
			var mk = function ( ico, label, fn, disabled ) {
				var b = el( 'button', 'dvx-ud-w-btn' ); b.type = 'button'; b.title = label; b.setAttribute( 'aria-label', label );
				b.appendChild( icon( ico ) ); b.disabled = !! disabled;
				b.addEventListener( 'click', function ( ev ) { ev.stopPropagation(); fn(); } );
				ctl.appendChild( b );
			};
			mk( 'left', t.movebefore, function () { self.move( w.id, -1 ); }, index === 0 );
			mk( 'right', t.moveafter, function () { self.move( w.id, 1 ); }, index === count - 1 );
			var cb = el( 'button', 'dvx-ud-w-btn dvx-ud-w-btn--color' ); cb.type = 'button'; cb.title = t.color; cb.setAttribute( 'aria-label', t.color );
				var sw = el( 'span', 'dvx-ud-swatch' ); cb.appendChild( sw );
				cb.addEventListener( 'click', function ( ev ) { ev.stopPropagation(); self.colorPicker( w, cb ); } );
				ctl.appendChild( cb );
				mk( 'close', t.remove, function () { self.mutate( w.id, function ( L, id ) { if ( L.hidden.indexOf( id ) < 0 ) { L.hidden.push( id ); } } ); } );
			head.appendChild( ctl );
			f.draggable = true;
			f.addEventListener( 'dragstart', function ( ev ) { ev.dataTransfer.setData( 'text/plain', w.id ); ev.dataTransfer.effectAllowed = 'move'; f.classList.add( 'is-drag' ); } );
			f.addEventListener( 'dragend', function () { f.classList.remove( 'is-drag' ); } );
			f.addEventListener( 'dragover', function ( ev ) { ev.preventDefault(); f.classList.add( 'is-over' ); } );
			f.addEventListener( 'dragleave', function () { f.classList.remove( 'is-over' ); } );
			f.addEventListener( 'drop', function ( ev ) {
				ev.preventDefault();
				var from = ev.dataTransfer.getData( 'text/plain' );
				var tr = f.getBoundingClientRect(), gr = f.parentElement.getBoundingClientRect(), tside = f._cur.cols === 2 ? 0 : ( ( tr.left - gr.left ) < gr.width / 2 - 20 ? 1 : 2 );
				if ( from && from !== w.id ) { self.mutate( from, function ( L ) { var i = L.order.indexOf( from ); L.order.splice( i, 1 ); L.order.splice( L.order.indexOf( w.id ), 0, from ); if ( tside && ( ! L.sizes[ from ] || L.sizes[ from ] === 1 ) ) { L.sides[ from ] = tside; } else { delete L.sides[ from ]; } } ); }
			} );
		}
		f.appendChild( head );

		var filtersHost = null, body = el( 'div', 'dvx-ud-w-body' ), st = w.filters.length ? this.stateOf( w.id ) : null, morph = null;
		var draw = function () {
			body.textContent = '';
			var c = st ? self.ctxFor( st ) : null;
			try { w.fill( body, c, sz, st ); } catch ( err ) { body.appendChild( el( 'p', 'dvx-ud-empty', t.nodata ) ); }
		};
		var refresh = function () {
			if ( filtersHost ) { var nb = self.filterBar( w, st, refresh ); filtersHost.replaceWith( nb ); filtersHost = nb; }
			draw();
		};
		var lastRow = w.rows[ w.rows.length - 1 ];
		/** Change the size at once (used while a border is dragged): the widget softens, then shows the design for the new size. */
		f._cur = { cols: e.cols, rows: e.rows, side: e.side };
		f._apply = function ( cols, rows, side ) {
			side = cols === 1 ? ( side || 0 ) : 0;
			if ( cols === f._cur.cols && rows === f._cur.rows && side === f._cur.side ) { return; }
			var colsChanged = cols !== f._cur.cols, rowsChanged = rows !== f._cur.rows;
			f._cur = { cols: cols, rows: rows, side: side };
			f.style.gridColumn = cols === 1 && side ? String( side ) : '';
			if ( ! colsChanged && ! rowsChanged ) { return; }
			sz.cols = cols; sz.rows = rows; sz.wide = cols === 2; sz.tall = w.rows.length > 1 && rows === lastRow;
			f.className = f.className.replace( /dvx-ud-w--[12]\b/, 'dvx-ud-w--' + cols );
			f.classList.toggle( 'is-tall', sz.tall );
			f.style.setProperty( '--r', String( rows ) );
			if ( st && sz.tall && ! filtersHost ) { filtersHost = self.filterBar( w, st, refresh ); f.insertBefore( filtersHost, body ); }
			if ( filtersHost && ! sz.tall ) { filtersHost.remove(); filtersHost = null; }
			body.classList.add( 'is-morph' );
			window.clearTimeout( morph );
			morph = window.setTimeout( function () { draw(); body.classList.remove( 'is-morph' ); }, 130 );
		};
		if ( st && e.tall ) { filtersHost = this.filterBar( w, st, refresh ); f.appendChild( filtersHost ); }
		f.appendChild( body );
		draw();
		if ( this.editing ) { this.attachResize( f, e ); }
		return f;
	};

	/** Save a new size without rebuilding the page (the widget already shows it). */
	App.prototype.commitSize = function ( w, cols, rows, side ) {
		var L = this.snapshot();
		if ( cols === w.def ) { delete L.sizes[ w.id ]; } else { L.sizes[ w.id ] = cols; }
		if ( rows === ( w.defRows || w.rows[ 0 ] ) ) { delete L.rows[ w.id ]; } else { L.rows[ w.id ] = rows; }
		if ( cols === 1 && side ) { L.sides[ w.id ] = side; } else { delete L.sides[ w.id ]; }
		this.layout = L;
		this.persist();
	};

	/** Grab any border or corner to change the size. Width (1 or 2 columns) follows the left and right edges, height the top and bottom edges; the widgets around it move to make room. */
	App.prototype.attachResize = function ( f, e ) {
		var self = this, t = this.t, w = e.w, canC = w.cols.length > 1, canR = w.rows.length > 1;
		var lo = w.rows[ 0 ], hi = w.rows[ w.rows.length - 1 ];
		var target = function ( start, dx, dy, axis, sx, sy ) {
			var colW = ( f.parentElement.clientWidth - 16 ) / 2, cols = start.cols, rows = start.rows, gx = dx * sx, gy = dy * sy;
			var side = start.side;
			if ( axis.indexOf( 'c' ) > -1 ) {
				if ( start.cols === 1 && gx > colW * 0.25 ) { cols = 2; side = 0; }
				else if ( start.cols === 2 && gx < -colW * 0.25 ) { cols = 1; side = sx > 0 ? 1 : 2; } // shrinking from the left edge keeps the right column, from the right edge the left column
			}
			if ( axis.indexOf( 'r' ) > -1 ) { if ( start.rows === lo && gy > 50 ) { rows = hi; } else if ( start.rows === hi && gy < -50 ) { rows = lo; } }
			return { cols: cols, rows: rows, side: cols === 1 ? side : 0 };
		};
		var settle = function ( g ) { f._apply( g.cols, g.rows, g.side ); self.commitSize( w, g.cols, g.rows, g.side ); e.cols = g.cols; e.rows = g.rows; e.side = g.side; };
		var grip = function ( kind, axis, sx, sy, label ) {
			var h = el( 'div', 'dvx-ud-rz dvx-ud-rz--' + kind );
			h.tabIndex = 0; h.setAttribute( 'role', 'separator' ); h.setAttribute( 'aria-label', label ); h.title = label;
			var px = 0, py = 0, on = false, start = null;
			h.addEventListener( 'pointerdown', function ( ev ) {
				if ( ev.button !== 0 ) { return; }
				ev.preventDefault(); ev.stopPropagation();
				on = true; px = ev.clientX; py = ev.clientY; start = { cols: f._cur.cols, rows: f._cur.rows, side: f._cur.side }; f.draggable = false; f.classList.add( 'is-resizing' );
				try { h.setPointerCapture( ev.pointerId ); } catch ( err ) { /* old browser */ }
			} );
			h.addEventListener( 'pointermove', function ( ev ) {
				if ( ! on ) { return; }
				var g = target( start, ev.clientX - px, ev.clientY - py, axis, sx, sy );
				f._apply( g.cols, g.rows, g.side );
			} );
			var end = function () {
				if ( ! on ) { return; }
				on = false; f.classList.remove( 'is-resizing' ); f.draggable = true;
				settle( f._cur );
			};
			h.addEventListener( 'pointerup', end );
			h.addEventListener( 'pointercancel', end );
			h.addEventListener( 'keydown', function ( ev ) {
				var k = ev.key, g = { cols: f._cur.cols, rows: f._cur.rows, side: f._cur.side }, grow = sx > 0 ? 'ArrowRight' : 'ArrowLeft', shrink = sx > 0 ? 'ArrowLeft' : 'ArrowRight', tall = sy > 0 ? 'ArrowDown' : 'ArrowUp', short = sy > 0 ? 'ArrowUp' : 'ArrowDown';
				if ( axis.indexOf( 'c' ) > -1 && ( k === grow || k === shrink ) ) { ev.preventDefault(); g.cols = k === grow ? w.cols[ w.cols.length - 1 ] : w.cols[ 0 ]; g.side = g.cols === 1 ? ( sx > 0 ? 1 : 2 ) : 0; settle( g ); }
				if ( axis.indexOf( 'r' ) > -1 && ( k === tall || k === short ) ) { ev.preventDefault(); g.rows = k === tall ? hi : lo; settle( g ); }
			} );
			f.appendChild( h );
		};
		if ( canC ) { grip( 'e', 'c', 1, 1, t.dragwidth ); grip( 'w', 'c', -1, 1, t.dragwidth ); }
		if ( canR ) { grip( 's', 'r', 1, 1, t.dragheight ); grip( 'n', 'r', 1, -1, t.dragheight ); }
		if ( canC && canR ) { grip( 'se', 'cr', 1, 1, t.dragboth ); grip( 'sw', 'cr', -1, 1, t.dragboth ); grip( 'ne', 'cr', 1, -1, t.dragboth ); grip( 'nw', 'cr', -1, -1, t.dragboth ); }
	};

	/** Move a widget one place among the visible ones. */
	App.prototype.move = function ( id, dir ) {
		this.mutate( id, function ( L ) {
			var vis = L.order.filter( function ( x ) { return L.hidden.indexOf( x ) < 0; } ), i = vis.indexOf( id ), j = i + dir;
			if ( j < 0 || j >= vis.length ) { return; }
			var other = vis[ j ], a = L.order.indexOf( id ), b = L.order.indexOf( other );
			L.order[ a ] = other; L.order[ b ] = id;
		} );
	};

	/** Edit mode: the last grid cell is a plus; it opens a menu of the widgets that are not on the dashboard yet. */
	App.prototype.addTile = function ( eff ) {
		var self = this, t = this.t, b = el( 'button', 'dvx-ud-addtile' );
		b.type = 'button';
		b.setAttribute( 'aria-haspopup', 'dialog' );
		b.setAttribute( 'aria-label', t.addwidget );
		var plus = el( 'span', 'dvx-ud-addtile-plus' );
		plus.setAttribute( 'aria-hidden', 'true' );
		plus.textContent = '+';
		b.appendChild( plus );
		b.appendChild( el( 'span', 'dvx-ud-addtile-text', t.addwidget ) );
		b.addEventListener( 'click', function () { self.picker( eff, b ); } );
		return b;
	};

	App.prototype.defaultColor = function () { return '#4da3ff'; };

	/** The brand-styled colour popup for one widget: a compact set of swatches, saved colours, and a "+" that opens a full picker. */
	App.prototype.colorPicker = function ( w, opener ) {
		var self = this, t = this.t, def = this.defaultColor(), HEX = /^#[0-9a-f]{6}$/i;
		var cur = ( this.effective().filter( function ( e ) { return e.w.id === w.id; } )[ 0 ] || {} ).color || '';
		var back = el( 'div', 'dvx-ud-pop-back' ), box = el( 'div', 'dvx-ud-pop dvx-ud-cp' ), head = el( 'div', 'dvx-ud-pop-head' );
		box.setAttribute( 'role', 'dialog' ); box.setAttribute( 'aria-modal', 'true' ); box.setAttribute( 'aria-label', t.color );
		var ttl = el( 'div', 'dvx-ud-cp-title' ); ttl.appendChild( el( 'strong', '', t.color ) ); ttl.appendChild( el( 'span', '', w.plugin && w.plugin.label !== w.title ? w.plugin.label + ' · ' + w.title : w.title ) );
		head.appendChild( ttl );
		var x = el( 'button', 'dvx-ud-w-btn' ); x.type = 'button'; x.setAttribute( 'aria-label', t.close ); x.appendChild( icon( 'close' ) ); head.appendChild( x ); box.appendChild( head );
		var onKey = function ( ev ) { if ( ev.key === 'Escape' ) { close(); } };
		var close = function () { document.removeEventListener( 'keydown', onKey ); back.remove(); if ( opener && opener.isConnected ) { opener.focus(); } };
		x.addEventListener( 'click', close );
		back.addEventListener( 'mousedown', function ( ev ) { if ( ev.target === back ) { close(); } } );
		document.addEventListener( 'keydown', onKey );

		var prev = el( 'div', 'dvx-ud-cp-preview' ); box.appendChild( prev );
		var swHost = el( 'div', 'dvx-ud-cp-grid' ); box.appendChild( swHost );
				var foot = el( 'div', 'dvx-ud-cp-foot' );
		var defBtn = el( 'button', 'dvx-ud-cta', t.usedefault ); defBtn.type = 'button';
		var ok = el( 'button', 'dvx-ud-cta dvx-ud-cta--primary', t.done ); ok.type = 'button'; ok.addEventListener( 'click', close );
		foot.appendChild( defBtn ); foot.appendChild( ok ); box.appendChild( foot );

		var PRESETS = [ '#4da3ff', '#b3d7ff', '#006fe6', '#ff64b4', '#ffc9e5', '#fc0082', '#a855f7', '#22c55e', '#14b8a6', '#f59e0b', '#f97316', '#ef4444', '#64748b', '#e4e8ee' ];
		var palette = function () { return Array.isArray( self.layout.palette ) ? self.layout.palette.slice() : []; };
		var apply = function ( val, save ) {
			var v = val && String( val ).toLowerCase() !== def ? String( val ).toLowerCase() : '';
			cur = v;
			var shown = v || def;
			prev.style.background = 'linear-gradient(135deg, ' + shown + ', color-mix(in srgb, ' + shown + ' 50%, #ffffff))';
			defBtn.disabled = ! v;
			[].forEach.call( swHost.querySelectorAll( '.dvx-ud-cp-sw' ), function ( b ) { b.classList.toggle( 'is-on', b.getAttribute( 'data-c' ) === shown.toLowerCase() ); } );
			var f = document.querySelector( '[data-widget="' + w.id + '"]' );
			if ( f ) { f.style.setProperty( '--wcu', shown ); }
			if ( save ) {
				var L = self.snapshot();
				if ( v ) { L.colors[ w.id ] = v; } else { delete L.colors[ w.id ]; }
				self.layout = L; self.persist();
			}
		};
		var swatch = function ( c, saved ) {
			var b = el( 'button', 'dvx-ud-cp-sw' + ( saved ? ' is-saved' : '' ) ); b.type = 'button'; b.style.background = c; b.setAttribute( 'data-c', c ); b.setAttribute( 'aria-label', c.toUpperCase() ); b.title = c.toUpperCase();
			b.addEventListener( 'click', function () { apply( c, true ); } );
			if ( saved ) {
				var rm = el( 'span', 'dvx-ud-cp-rm', '×' ); rm.title = t.removecolor; rm.setAttribute( 'role', 'button' ); rm.setAttribute( 'aria-label', t.removecolor );
				rm.addEventListener( 'click', function ( ev ) {
					ev.stopPropagation();
					var L = self.snapshot(); L.palette = L.palette.filter( function ( h ) { return h !== c; } );
					self.layout = L; self.persist(); drawSwatches(); apply( cur, false );
				} );
				b.appendChild( rm );
			}
			return b;
		};
		var drawSwatches = function () {
			swHost.textContent = '';
			PRESETS.forEach( function ( c ) { swHost.appendChild( swatch( c, false ) ); } );
			palette().forEach( function ( c ) { swHost.appendChild( swatch( c, true ) ); } );
			var plus = el( 'button', 'dvx-ud-cp-sw dvx-ud-cp-plus', '+' ); plus.type = 'button'; plus.title = t.addcolor; plus.setAttribute( 'aria-label', t.addcolor );
			plus.addEventListener( 'click', function () { openPanel(); } );
			swHost.appendChild( plus );
		};

		// The full picker: a saturation/brightness square with a draggable dot, a hue slider, the code, all in one place.
		var h = 210, sat = 0.7, val = 1;
		var toHex = function ( hh, ss, vv ) {
			var c = vv * ss, xx = c * ( 1 - Math.abs( ( hh / 60 ) % 2 - 1 ) ), m = vv - c, r = 0, g = 0, bl = 0;
			if ( hh < 60 ) { r = c; g = xx; } else if ( hh < 120 ) { r = xx; g = c; } else if ( hh < 180 ) { g = c; bl = xx; } else if ( hh < 240 ) { g = xx; bl = c; } else if ( hh < 300 ) { r = xx; bl = c; } else { r = c; bl = xx; }
			return '#' + [ r + m, g + m, bl + m ].map( function ( n ) { var k = Math.round( n * 255 ).toString( 16 ); return k.length < 2 ? '0' + k : k; } ).join( '' );
		};
		var fromHex = function ( hx ) {
			var r = parseInt( hx.substr( 1, 2 ), 16 ) / 255, g = parseInt( hx.substr( 3, 2 ), 16 ) / 255, bl = parseInt( hx.substr( 5, 2 ), 16 ) / 255, mx = Math.max( r, g, bl ), mn = Math.min( r, g, bl ), d = mx - mn, hh = 0;
			if ( d ) { hh = mx === r ? ( ( g - bl ) / d ) % 6 : ( mx === g ? ( bl - r ) / d + 2 : ( r - g ) / d + 4 ); hh *= 60; if ( hh < 0 ) { hh += 360; } }
			return { h: hh, s: mx ? d / mx : 0, v: mx };
		};
		var openPanel = function () {
			var panel = el( 'div', 'dvx-ud-cp-panel' ), sub = el( 'div', 'dvx-ud-pop-back dvx-ud-pop-back--top' ), sbox = el( 'div', 'dvx-ud-pop dvx-ud-cp dvx-ud-cp-sub' ), shead = el( 'div', 'dvx-ud-pop-head' );
			sbox.setAttribute( 'role', 'dialog' ); sbox.setAttribute( 'aria-modal', 'true' ); sbox.setAttribute( 'aria-label', t.addcolor );
			shead.appendChild( el( 'strong', 'dvx-ud-cp-title-text', t.addcolor ) );
			var sx = el( 'button', 'dvx-ud-w-btn' ); sx.type = 'button'; sx.setAttribute( 'aria-label', t.close ); sx.appendChild( icon( 'close' ) ); shead.appendChild( sx );
			sbox.appendChild( shead ); sbox.appendChild( panel ); sub.appendChild( sbox );
			var area = el( 'div', 'dvx-ud-cp-area' ), dot = el( 'span', 'dvx-ud-cp-dot' ); area.appendChild( dot );
			var hue = el( 'div', 'dvx-ud-cp-hue' ), thumb = el( 'span', 'dvx-ud-cp-thumb' ); hue.appendChild( thumb );
			var row = el( 'div', 'dvx-ud-cp-row' ), chip = el( 'span', 'dvx-ud-cp-chip' ), code = el( 'input', 'dvx-ud-cp-hex' );
			code.type = 'text'; code.maxLength = 7; code.spellcheck = false; code.setAttribute( 'aria-label', t.custom );
			row.appendChild( code );
			var modes = el( 'div', 'dvx-ud-cp-modes' ), fieldSets = {}, fields = {}, modeBtns = {};
			var num = function ( key, max, label ) { var w2 = el( 'label', 'dvx-ud-cp-num' ), i = el( 'input' ); i.type = 'number'; i.min = 0; i.max = max; i.step = 1; i.setAttribute( 'aria-label', label ); i.placeholder = label; w2.appendChild( el( 'span', '', label ) ); w2.appendChild( i ); fields[ key ] = i; return w2; };
			fieldSets.hex = row; fieldSets.rgb = el( 'div', 'dvx-ud-cp-row dvx-ud-cp-nums' ); fieldSets.hsl = el( 'div', 'dvx-ud-cp-row dvx-ud-cp-nums' );
			[ [ 'r', 255, 'R' ], [ 'g', 255, 'G' ], [ 'b', 255, 'B' ] ].forEach( function ( a ) { fieldSets.rgb.appendChild( num( a[ 0 ], a[ 1 ], a[ 2 ] ) ); } );
			[ [ 'hh', 359, 'H' ], [ 'ss', 100, 'S %' ], [ 'll', 100, 'L %' ] ].forEach( function ( a ) { fieldSets.hsl.appendChild( num( a[ 0 ], a[ 1 ], a[ 2 ] ) ); } );
			var pick = el( 'div', 'dvx-ud-dd' ), ddBtn = el( 'button', 'dvx-ud-dd-btn' ), ddMenu = el( 'ul', 'dvx-ud-dd-menu' ), ddVal = el( 'span', '', 'HEX' ), ddCaret = el( 'span', 'dvx-ud-dd-caret' );
			ddBtn.type = 'button'; ddBtn.setAttribute( 'aria-haspopup', 'listbox' ); ddBtn.setAttribute( 'aria-expanded', 'false' ); ddBtn.setAttribute( 'aria-label', t.custom );
			ddBtn.appendChild( ddVal ); ddBtn.appendChild( ddCaret ); ddMenu.setAttribute( 'role', 'listbox' ); ddMenu.hidden = true;
			var ddClose = function () { ddMenu.hidden = true; ddBtn.setAttribute( 'aria-expanded', 'false' ); };
			[ [ 'hex', 'HEX' ], [ 'rgb', 'RGB' ], [ 'hsl', 'HSL' ] ].forEach( function ( m, i2 ) {
				var li = el( 'li', 'dvx-ud-dd-opt' + ( i2 === 0 ? ' is-on' : '' ), m[ 1 ] ); li.setAttribute( 'role', 'option' ); li.tabIndex = -1;
				var choose = function () {
					ddVal.textContent = m[ 1 ];
					[].forEach.call( ddMenu.children, function ( c2 ) { c2.classList.toggle( 'is-on', c2 === li ); } );
					Object.keys( fieldSets ).forEach( function ( k ) { fieldSets[ k ].hidden = k !== m[ 0 ]; } );
					ddClose(); ddBtn.focus();
				};
				li.addEventListener( 'click', choose );
				li.addEventListener( 'keydown', function ( ev ) { if ( ev.key === 'Enter' || ev.key === ' ' ) { ev.preventDefault(); choose(); } else if ( ev.key === 'ArrowDown' && li.nextSibling ) { ev.preventDefault(); li.nextSibling.focus(); } else if ( ev.key === 'ArrowUp' && li.previousSibling ) { ev.preventDefault(); li.previousSibling.focus(); } else if ( ev.key === 'Escape' ) { ev.stopPropagation(); ddClose(); ddBtn.focus(); } } );
				ddMenu.appendChild( li );
			} );
			ddBtn.addEventListener( 'click', function () { var open = ddMenu.hidden; ddMenu.hidden = ! open; ddBtn.setAttribute( 'aria-expanded', open ? 'true' : 'false' ); if ( open ) { ( ddMenu.querySelector( '.is-on' ) || ddMenu.firstChild ).focus(); } } );
			document.addEventListener( 'mousedown', function ddOut( ev ) { if ( ! pick.isConnected ) { document.removeEventListener( 'mousedown', ddOut ); return; } if ( ! pick.contains( ev.target ) ) { ddClose(); } } );
			pick.appendChild( ddBtn ); pick.appendChild( ddMenu );
			fieldSets.rgb.hidden = true; fieldSets.hsl.hidden = true;
			var acts = el( 'div', 'dvx-ud-cp-foot' ), cancel = el( 'button', 'dvx-ud-cta', t.cancel ), add = el( 'button', 'dvx-ud-cta dvx-ud-cta--primary', t.savecolor );
			cancel.type = 'button'; add.type = 'button'; acts.appendChild( cancel ); acts.appendChild( add );
			panel.appendChild( area ); panel.appendChild( hue ); var line = el( 'div', 'dvx-ud-cp-line' ), fwrap = el( 'div', 'dvx-ud-cp-fields' ); fwrap.appendChild( fieldSets.hex ); fwrap.appendChild( fieldSets.rgb ); fwrap.appendChild( fieldSets.hsl ); line.appendChild( chip ); line.appendChild( fwrap ); line.appendChild( pick ); panel.appendChild( line ); panel.appendChild( acts );
			var start = cur || def; var hv = fromHex( HEX.test( start ) ? start : '#4da3ff' ); h = hv.h; sat = hv.s; val = hv.v;
			var paint = function ( skip ) {
				var hx = toHex( h, sat, val );
				area.style.background = 'linear-gradient(to top, #000, rgba(0,0,0,0)), linear-gradient(to right, #fff, hsl(' + Math.round( h ) + ',100%,50%))';
				dot.style.left = ( sat * 100 ) + '%'; dot.style.top = ( ( 1 - val ) * 100 ) + '%'; dot.style.background = hx;
				thumb.style.left = ( h / 360 * 100 ) + '%'; thumb.style.background = 'hsl(' + Math.round( h ) + ',100%,50%)';
				chip.style.background = hx;
				var rgbv = [ 1, 3, 5 ].map( function ( i2 ) { return parseInt( hx.substr( i2, 2 ), 16 ); } ), l2 = val * ( 1 - sat / 2 ), s2 = ( l2 === 0 || l2 === 1 ) ? 0 : ( val - l2 ) / Math.min( l2, 1 - l2 );
				var vals = { hex: hx.toUpperCase(), r: rgbv[ 0 ], g: rgbv[ 1 ], b: rgbv[ 2 ], hh: Math.round( h ), ss: Math.round( s2 * 100 ), ll: Math.round( l2 * 100 ) };
				code.value !== undefined && skip !== code && ( code.value = vals.hex );
				Object.keys( fields ).forEach( function ( k ) { if ( skip !== fields[ k ] ) { fields[ k ].value = vals[ k ]; } } );
				prev.style.background = 'linear-gradient(135deg, ' + hx + ', color-mix(in srgb, ' + hx + ' 50%, #ffffff))';
				var f = document.querySelector( '[data-widget="' + w.id + '"]' ); if ( f ) { f.style.setProperty( '--wcu', hx ); }
				return hx;
			};
			var drag = function ( host, fn ) {
				host.addEventListener( 'pointerdown', function ( ev ) {
					ev.preventDefault(); host.setPointerCapture( ev.pointerId );
					var move = function ( e2 ) { var r = host.getBoundingClientRect(); fn( Math.min( 1, Math.max( 0, ( e2.clientX - r.left ) / r.width ) ), Math.min( 1, Math.max( 0, ( e2.clientY - r.top ) / r.height ) ) ); paint(); };
					var up = function () { host.removeEventListener( 'pointermove', move ); host.removeEventListener( 'pointerup', up ); };
					host.addEventListener( 'pointermove', move ); host.addEventListener( 'pointerup', up ); move( ev );
				} );
			};
			drag( area, function ( px, py ) { sat = px; val = 1 - py; } );
			drag( hue, function ( px ) { h = px * 359.99; } );
			code.addEventListener( 'input', function () {
				var v = code.value.trim(); if ( v.charAt( 0 ) !== '#' ) { v = '#' + v; }
				if ( HEX.test( v ) ) { var o = fromHex( v ); h = o.h; sat = o.s; val = o.v; paint( code ); }
			} );
			var subKey = function ( ev ) { if ( ev.key === 'Escape' ) { ev.stopPropagation(); closeSub(); } };
			var closeSub = function () { document.removeEventListener( 'keydown', subKey, true ); sub.remove(); apply( cur, false ); code.blur(); };
			document.addEventListener( 'keydown', subKey, true );
			sx.addEventListener( 'click', closeSub );
			sub.addEventListener( 'mousedown', function ( ev ) { if ( ev.target === sub ) { closeSub(); } } );
			cancel.addEventListener( 'click', closeSub );
			add.addEventListener( 'click', function () {
				var hx = toHex( h, sat, val ), L = self.snapshot();
				if ( L.palette.indexOf( hx ) < 0 && PRESETS.indexOf( hx ) < 0 ) { L.palette.push( hx ); L.palette = L.palette.slice( -14 ); }
				self.layout = L; document.removeEventListener( 'keydown', subKey, true ); sub.remove(); drawSwatches(); apply( hx, true );
			} );
			var fromRgb = function ( src ) {
				var v3 = [ fields.r, fields.g, fields.b ].map( function ( i2 ) { return parseInt( i2.value, 10 ); } );
				if ( v3.some( function ( n ) { return isNaN( n ) || n < 0 || n > 255; } ) ) { return; }
				var hx = '#' + v3.map( function ( n ) { var k = n.toString( 16 ); return k.length < 2 ? '0' + k : k; } ).join( '' ), o = fromHex( hx ); h = o.h; sat = o.s; val = o.v; paint( src );
			};
			var fromHsl = function ( src ) {
				var H = parseFloat( fields.hh.value ), S = parseFloat( fields.ss.value ), L = parseFloat( fields.ll.value );
				if ( isNaN( H ) || isNaN( S ) || isNaN( L ) || H < 0 || H > 360 || S < 0 || S > 100 || L < 0 || L > 100 ) { return; }
				S /= 100; L /= 100; var v2 = L + S * Math.min( L, 1 - L ); h = H % 360; sat = v2 ? 2 * ( 1 - L / v2 ) : 0; val = v2; paint( src );
			};
			[ 'r', 'g', 'b' ].forEach( function ( k ) { fields[ k ].addEventListener( 'input', function () { fromRgb( fields[ k ] ); } ); } );
			[ 'hh', 'ss', 'll' ].forEach( function ( k ) { fields[ k ].addEventListener( 'input', function () { fromHsl( fields[ k ] ); } ); } );
			document.body.appendChild( sub );
			paint(); code.focus();
		};

		defBtn.addEventListener( 'click', function () { apply( '', true ); } );
		drawSwatches(); apply( cur, false );
		back.appendChild( box ); document.body.appendChild( back );
		ok.focus();
	};

	/** Export what is on the screen now (also unsaved changes) as a PDF report: a print-ready page in a hidden frame, saved as PDF from the print dialog. */
	App.prototype.exportReport = function () {
		var self = this, t = this.t, d = JSON.parse( JSON.stringify( this.d ) );
		d.layout = this.snapshot(); d.exportMode = true; d.ajax = null;
		var css = [].map.call( document.querySelectorAll( 'link[rel="stylesheet"]' ), function ( l ) { return l.href; } ).filter( function ( h ) { return /davix-usage\.css/.test( h ); } );
		var js = [].map.call( document.querySelectorAll( 'script[src]' ), function ( x ) { return x.src; } ).filter( function ( h ) { return /davix-usage\.js/.test( h ); } );
		var model = ( d.models || {} )[ d.context ], label = model ? model.label : ( this.multi ? 'Davix AI Engine' : d.context ), site = d.site || {};
		var esc = function ( x ) { return String( x ).replace( /[&<>"]/g, function ( c ) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ c ]; } ); };
		var now = new Date().toLocaleString();
		var logo = document.querySelector( '.davix-admin-header-logo' ), logoUrl = logo ? logo.src : '';
		var intro = ( t.reportintro || 'This report is a snapshot of the %1$s dashboard of %2$s. It shows the widgets chosen on the dashboard at the moment of export, with the same numbers, charts and colours. Figures cover the period set in each widget (by default the current month).' ).replace( '%1$s', label ).replace( '%2$s', site.name || site.url || '' );
		var html = '<!doctype html><html><head><meta charset="utf-8"><title>' + esc( label + ' - ' + ( t.report || 'Dashboard report' ) ) + '</title>' +
			css.map( function ( h ) { return '<link rel="stylesheet" href="' + esc( h ) + '">'; } ).join( '' ) +
			'<style>@page{size:A4 landscape;margin:10mm 10mm 16mm}html,body{margin:0;background:#0b0d10;color:#e4e8ee;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;-webkit-print-color-adjust:exact;print-color-adjust:exact}' +
			'.rep{width:1040px;margin:0 auto;padding:6px 0 30px}' +
			'.rep-head{display:flex;justify-content:space-between;align-items:center;gap:24px;padding:22px 26px;margin-bottom:14px;border-radius:18px;border:1px solid rgba(77,163,255,.45);background:radial-gradient(120% 160% at 0% 0%,rgba(77,163,255,.32),transparent 60%),radial-gradient(120% 160% at 100% 100%,rgba(255,100,180,.26),transparent 60%),#161a22}' +
			'.rep-brand{display:flex;align-items:center;gap:16px;min-width:0}.rep-brand img{height:56px;width:auto;max-width:110px;object-fit:contain}' +
			'.rep-kicker{font-size:11px;letter-spacing:.16em;text-transform:uppercase;color:#ffc9e5;font-weight:700}.rep-head h1{margin:2px 0 0;font-size:26px;line-height:1.15;color:#fff}.rep-head p{margin:4px 0 0;color:#b3d7ff;font-size:13px}' +
			'.rep-meta{text-align:right;font-size:12px;color:#c9d1dc;line-height:1.7;flex:0 0 auto}.rep-meta strong{color:#fff;font-size:14px}' +
			'.rep-intro{margin:0 0 16px;padding:12px 18px;border-radius:12px;border:1px solid rgba(255,255,255,.1);border-left:4px solid #4da3ff;background:rgba(255,255,255,.03);color:#cdd3dc;font-size:12.5px;line-height:1.6}' +
			'.rep-foot{display:flex;justify-content:space-between;gap:16px;margin-top:16px;padding-top:10px;border-top:1px solid rgba(255,255,255,.12);font-size:11px;color:#8b93a1}.rep-foot b{color:#b3d7ff}' +
			'.dvx-ud-toolbar{display:none!important}.dvx-ud-w{break-inside:avoid}@media print{.rep-foot{position:fixed;left:0;right:0;bottom:-12mm;margin:0 10mm;background:#0b0d10}}</style></head><body class="wp-admin"><div class="rep">' +
			'<header class="rep-head"><div class="rep-brand">' + ( logoUrl ? '<img src="' + esc( logoUrl ) + '" alt="">' : '' ) + '<div><div class="rep-kicker">' + esc( t.report || 'Dashboard report' ) + '</div><h1>' + esc( label ) + '</h1><p>' + esc( site.name || '' ) + '</p></div></div><div class="rep-meta"><strong>' + esc( site.url || '' ) + '</strong><br>' + esc( ( t.generated || 'Generated' ) + ' ' + now ) + '</div></header>' +
			'<p class="rep-intro">' + esc( intro ) + '</p>' +
			'<div class="dvx-ud" data-dvx-usage-dashboard><script type="application/json" class="dvx-ud-data">' + JSON.stringify( d ).replace( /</g, '\u003c' ) + '<\/script><div class="dvx-ud-root"></div></div>' +
			'<div class="rep-foot"><span>Report created by <b>' + esc( label ) + '</b> · Davix</span><span>' + esc( site.url || '' ) + '</span></div></div>' +
			js.map( function ( h ) { return '<script src="' + esc( h ) + '"><\/script>'; } ).join( '' ) + '</body></html>';
		var fr = document.createElement( 'iframe' );
		fr.setAttribute( 'aria-hidden', 'true' ); fr.style.cssText = 'position:fixed;left:-12000px;top:0;width:1100px;height:900px;border:0;visibility:hidden';
		document.body.appendChild( fr );
		var doc = fr.contentWindow.document; doc.open(); doc.write( html ); doc.close();
		var done = false, go = function () {
			if ( done ) { return; } done = true;
			window.setTimeout( function () {
				try { fr.contentWindow.focus(); fr.contentWindow.print(); } catch ( e ) { /* printing blocked */ }
				window.setTimeout( function () { fr.remove(); }, 60000 );
			}, 1200 );
		};
		fr.addEventListener( 'load', go ); window.setTimeout( go, 2500 );
	};

	App.prototype.picker = function ( eff, opener ) {
		var self = this, t = this.t, hidden = eff.filter( function ( e ) { return e.hidden; } );
		var back = el( 'div', 'dvx-ud-pop-back' ), box = el( 'div', 'dvx-ud-pop' ), head = el( 'div', 'dvx-ud-pop-head' );
		box.setAttribute( 'role', 'dialog' ); box.setAttribute( 'aria-modal', 'true' ); box.setAttribute( 'aria-label', t.addwidget );
		head.appendChild( el( 'strong', '', t.addwidget ) );
		var x = el( 'button', 'dvx-ud-w-btn' ); x.type = 'button'; x.setAttribute( 'aria-label', t.close ); x.appendChild( icon( 'close' ) );
		head.appendChild( x ); box.appendChild( head );
		var onKey = function ( ev ) { if ( ev.key === 'Escape' ) { close(); } };
		var close = function () { document.removeEventListener( 'keydown', onKey ); back.remove(); if ( opener && opener.isConnected ) { opener.focus(); } };
		x.addEventListener( 'click', close );
		back.addEventListener( 'mousedown', function ( ev ) { if ( ev.target === back ) { close(); } } );
		document.addEventListener( 'keydown', onKey );

		var groups = {}, order = [];
		hidden.forEach( function ( e ) { var g = e.w.group; if ( ! groups[ g ] ) { groups[ g ] = []; order.push( g ); } groups[ g ].push( e ); } );
		var list = el( 'div', 'dvx-ud-pop-list' );
		order.forEach( function ( g ) {
			var first = groups[ g ][ 0 ].w, title = el( 'div', 'dvx-ud-pop-group' );
			if ( first.plugin ) { var dot = el( 'span', 'dvx-ud-dot' ); dot.style.background = first.plugin.color; title.appendChild( dot ); }
			title.appendChild( document.createTextNode( first.plugin ? first.plugin.label : t.aiusage ) );
			list.appendChild( title );
			groups[ g ].forEach( function ( e ) {
				var item = el( 'button', 'dvx-ud-pop-item', e.w.title );
				item.type = 'button';
				item.addEventListener( 'click', function () {
					document.removeEventListener( 'keydown', onKey );
					back.remove();
					// The new widget takes the place of the plus: it goes last, and the plus moves one cell on.
					self.mutate( e.w.id, function ( L, id ) {
						L.hidden.splice( L.hidden.indexOf( id ), 1 );
						L.order.splice( L.order.indexOf( id ), 1 );
						L.order.push( id );
					} );
				} );
				list.appendChild( item );
			} );
		} );
		box.appendChild( list );
		var reset = el( 'button', 'dvx-ud-link-btn', t.reset ); reset.type = 'button';
		reset.addEventListener( 'click', function () { document.removeEventListener( 'keydown', onKey ); back.remove(); self.layout = {}; self.persist(); self.build(); } );
		box.appendChild( reset );
		back.appendChild( box );
		document.body.appendChild( back );
		var firstItem = box.querySelector( '.dvx-ud-pop-item' );
		if ( firstItem ) { firstItem.focus(); }
	};

	// ── widget content: shared bits ────────────────────────────────────────────
	/** A vertical ranking: name, value and share, each with a bar. */
	App.prototype.rankList = function ( items, metric, grand ) {
		var list = el( 'div', 'dvx-ud-leader dvx-ud-leader--lite dvx-ud-rank' );
		items.forEach( function ( it ) {
			var row = el( 'div', 'dvx-ud-leader-row' ), name = el( 'div', 'dvx-ud-leader-name' ), dot = el( 'span', 'dvx-ud-dot' );
			dot.style.background = it.color; name.appendChild( dot ); name.appendChild( el( 'span', '', it.name ) );
			var pct = Math.round( it.value / ( grand || 1 ) * 100 ), vv = el( 'strong', 'dvx-ud-leader-val', fmt( metric, it.value ) ); vv.title = pct + '%'; name.appendChild( vv );
			var bar = el( 'div', 'dvx-ud-leader-bar' ), fill = el( 'span' );
			fill.style.width = ( it.value / ( grand || 1 ) * 100 ) + '%'; fill.style.background = it.color; bar.appendChild( fill );
			row.appendChild( name ); row.appendChild( bar ); list.appendChild( row );
		} );
		return list;
	};
	/** cols: [ { label, cls } ]; rows: arrays of strings or nodes. Built from plain blocks so no other table styling or script touches it. */
	App.prototype.table = function ( cols, rows ) {
		var wrap = el( 'div', 'dvx-ud-tbl' ), head = el( 'div', 'dvx-ud-tr dvx-ud-tr--head' );
		wrap.setAttribute( 'role', 'table' ); head.setAttribute( 'role', 'row' );
		cols.forEach( function ( c, i ) { var th = el( 'div', 'dvx-ud-td' + ( i === 0 ? ' dvx-ud-td--first' : '' ) + ( c.cls ? ' ' + c.cls : '' ), c.label ); th.setAttribute( 'role', 'columnheader' ); head.appendChild( th ); } );
		wrap.appendChild( head );
		rows.forEach( function ( r ) {
			var row = el( 'div', 'dvx-ud-tr' ); row.setAttribute( 'role', 'row' );
			r.forEach( function ( cell, i ) {
				var td = el( 'div', 'dvx-ud-td' + ( i === 0 ? ' dvx-ud-td--first' : '' ) + ( cols[ i ].cls ? ' ' + cols[ i ].cls : '' ) );
				td.setAttribute( 'role', 'cell' );
				if ( cell && cell.nodeType ) { td.appendChild( cell ); } else { td.textContent = cell; td.title = String( cell ); }
				row.appendChild( td );
			} );
			wrap.appendChild( row );
		} );
		return wrap;
	};
	App.prototype.dotName = function ( color, name ) {
		var s = el( 'span', 'dvx-ud-cellname' ), dot = el( 'span', 'dvx-ud-dot' );
		dot.style.background = color; s.appendChild( dot ); s.appendChild( document.createTextNode( name ) );
		return s;
	};
	/** The few biggest contributors to a number (plugins, or features when one plugin), as small bars. */
	App.prototype.topBreakdown = function ( host, c, mk, n ) {
		var self = this, group = this.multi ? 'plugin' : 'feature', agg = {}, grand = 0;
		c.rows.forEach( function ( x ) {
			var v = mk === 'cost' ? x[ 8 ] : ( mk === 'tokens' ? x[ 5 ] + x[ 6 ] : x[ 7 ] ), k = self.keyOf( c.st, x, group );
			agg[ k ] = ( agg[ k ] || 0 ) + v; grand += v;
		} );
		var keys = Object.keys( agg ).sort( function ( a, b ) { return agg[ b ] - agg[ a ]; } ).slice( 0, n );
		if ( ! keys.length || ! grand ) { return; }
		host.appendChild( el( 'div', 'dvx-ud-w-sub', this.multi ? this.t.plugins : this.t.feature ) );
		var list = el( 'div', 'dvx-ud-leader dvx-ud-leader--lite' );
		keys.forEach( function ( k, i ) {
			var row = el( 'div', 'dvx-ud-leader-row' ), color = self.colorFor( k, i, group ), name = el( 'div', 'dvx-ud-leader-name' ), dot = el( 'span', 'dvx-ud-dot' );
			dot.style.background = color; name.appendChild( dot ); name.appendChild( el( 'span', '', self.labelOf( k, group ) ) );
			name.appendChild( el( 'strong', 'dvx-ud-leader-val', fmt( mk, agg[ k ] ) ) );
			var bar = el( 'div', 'dvx-ud-leader-bar' ), fill = el( 'span' );
			fill.style.width = ( agg[ k ] / grand * 100 ) + '%'; fill.style.background = color; bar.appendChild( fill );
			row.appendChild( name ); row.appendChild( bar ); list.appendChild( row );
		} );
		host.appendChild( list );
	};
	/** A small bar chart of a number by day of the week. */
	App.prototype.weekdayMini = function ( host, c, mk ) {
		var names = [ 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun' ], vals = [ 0, 0, 0, 0, 0, 0, 0 ], total = 0;
		c.rows.forEach( function ( x ) { var v = mk === 'cost' ? x[ 8 ] : ( mk === 'tokens' ? x[ 5 ] + x[ 6 ] : x[ 7 ] ), d = ( parse( x[ 0 ] ).getUTCDay() + 6 ) % 7; vals[ d ] += v; total += v; } );
		if ( ! total ) { return; }
		host.appendChild( el( 'div', 'dvx-ud-w-sub', this.t.weekday ) );
		var wrap = el( 'div', 'dvx-ud-chartwrap' ); host.appendChild( wrap );
		this.drawSeries( wrap, { labels: names, series: [ { name: this.t.total, color: '#ff64b4', values: vals } ], mode: 'stack', fmt: function ( v ) { return fmt( mk, v ); }, h: 120 } );
	};
	/** The biggest contributors to a number, grouped by plugin, feature, model or provider. */
	App.prototype.topBreakdownBy = function ( host, c, mk, n, group, label ) {
		var self = this, agg = {}, grand = 0;
		c.rows.forEach( function ( x ) {
			var v = mk === 'cost' ? x[ 8 ] : ( mk === 'tokens' ? x[ 5 ] + x[ 6 ] : x[ 7 ] ), k = self.keyOf( c.st, x, group );
			agg[ k ] = ( agg[ k ] || 0 ) + v; grand += v;
		} );
		var keys = Object.keys( agg ).sort( function ( a, b ) { return agg[ b ] - agg[ a ]; } ).slice( 0, n );
		if ( ! keys.length || ! grand ) { return; }
		var box = el( 'div', 'dvx-ud-brk' );
		box.appendChild( el( 'div', 'dvx-ud-w-sub', label ) );
		var list = el( 'div', 'dvx-ud-leader dvx-ud-leader--lite dvx-ud-rank' );
		keys.forEach( function ( k, i ) {
			var row = el( 'div', 'dvx-ud-leader-row' ), color = self.colorFor( k, i, group ), name = el( 'div', 'dvx-ud-leader-name' ), dot = el( 'span', 'dvx-ud-dot' );
			dot.style.background = color; name.appendChild( dot ); name.appendChild( el( 'span', '', self.labelOf( k, group ) ) );
			name.appendChild( el( 'strong', 'dvx-ud-leader-val', fmt( mk, agg[ k ] ) ) );
			var bar = el( 'div', 'dvx-ud-leader-bar' ), fill = el( 'span' );
			fill.style.width = ( agg[ k ] / grand * 100 ) + '%'; fill.style.background = color; bar.appendChild( fill );
			row.appendChild( name ); row.appendChild( bar ); list.appendChild( row );
		} );
		box.appendChild( list ); host.appendChild( box );
	};
	/** Average, busiest day and the previous period, for a big stat widget. */
	App.prototype.statFacts = function ( body, c, mk, series ) {
		var t = this.t, g = el( 'div', 'dvx-ud-facts' ), sum = 0, best = 0, bi = -1;
		series.values.forEach( function ( v, i ) { sum += v; if ( v > best ) { best = v; bi = i; } } );
		var add = function ( label, value ) { var f = el( 'div', 'dvx-ud-fact' ); f.appendChild( el( 'span', '', label ) ); f.appendChild( el( 'strong', '', value ) ); g.appendChild( f ); };
		add( t.avgday, fmt( mk, series.values.length ? sum / series.values.length : 0 ) );
		add( t.busiest, bi > -1 ? dayLabel( series.days[ bi ] ) + ' · ' + fmt( mk, best ) : '–' );
		var prev = mk === 'cost' ? c.ptot.cost : ( mk === 'tokens' ? c.ptot.pt + c.ptot.ct : c.ptot.n );
		add( t.prevperiod, fmt( mk, prev ) );
		body.appendChild( g );
	};
	App.prototype.delta = function ( now, before ) {
		if ( ! before ) { return null; }
		var p = Math.round( ( now - before ) / before * 100 );
		var d = el( 'span', 'dvx-ud-delta dvx-ud-delta--' + ( p > 0 ? 'up' : ( p < 0 ? 'down' : 'flat' ) ), ( p > 0 ? '▲ ' : ( p < 0 ? '▼ ' : '' ) ) + Math.abs( p ) + '%' );
		d.title = this.t.vsprev;
		return d;
	};
	App.prototype.bigStat = function ( body, big, delta, sub ) {
		var row = el( 'div', 'dvx-ud-stat-row' );
		row.appendChild( el( 'span', 'dvx-ud-stat-big', big ) );
		if ( delta ) { row.appendChild( delta ); }
		body.appendChild( row );
		if ( sub ) { body.appendChild( el( 'div', 'dvx-ud-stat-sub', sub ) ); }
	};
	App.prototype.meter = function ( ratio, level, color ) {
		var m = el( 'div', 'dvx-ud-meter dvx-ud-meter--' + level ), i = el( 'span' );
		i.style.width = Math.max( 0, Math.min( 100, ratio * 100 ) ) + '%';
		if ( level === 'ok' && color ) { i.style.background = color; }
		m.appendChild( i );
		return m;
	};
	App.prototype.splitBar = function ( a, b ) {
		var m = el( 'div', 'dvx-ud-split' ), x = el( 'span' ), y = el( 'span' ), s = ( a + b ) || 1;
		x.style.width = ( a / s * 100 ) + '%'; y.style.width = ( b / s * 100 ) + '%';
		m.appendChild( x ); m.appendChild( y );
		return m;
	};
	App.prototype.empty = function ( body ) { body.appendChild( el( 'p', 'dvx-ud-empty', this.t.nodata ) ); };

	// ── chart drawing (width-aware: text and spacing follow the widget's real width) ──
	/** o: { labels, series:[{name,color,values}], mode:'stack'|'line', fmt, h } */
	App.prototype.drawSeries = function ( host, o ) {
		var self = this;
		var tip = el( 'div', 'dvx-ud-tip' ); tip.hidden = true;
		var holder = el( 'div', 'dvx-ud-svgwrap' );
		host.appendChild( holder ); host.appendChild( tip );
		responsive( holder, function ( W ) {
			holder.textContent = '';
			var narrow = W < 420, H = o.h || ( narrow ? 190 : 250 ), L = narrow ? 38 : 46, B = 26, T = 10, R = 6, n = o.labels.length;
			var totals = o.labels.map( function ( _, i ) { var s = 0; o.series.forEach( function ( x ) { s += x.values[ i ] || 0; } ); return s; } );
			var maxV = 0;
			if ( o.mode === 'line' ) { o.series.forEach( function ( x ) { x.values.forEach( function ( v ) { if ( v > maxV ) { maxV = v; } } ); } ); }
			else { totals.forEach( function ( v ) { if ( v > maxV ) { maxV = v; } } ); }
			var nice = niceMax( maxV || 1 ), cw = ( W - L - R ) / Math.max( 1, n ), ph = H - T - B;
			var root = svg( 'svg', { width: W, height: H, viewBox: '0 0 ' + W + ' ' + H, class: 'dvx-ud-svg', role: 'img' } );
			for ( var g = 0; g <= 4; g++ ) {
				var y = T + ph - ph * g / 4;
				root.appendChild( svg( 'line', { x1: L, x2: W - R, y1: y, y2: y, class: 'dvx-ud-grid-line' } ) );
				var tx = svg( 'text', { x: L - 6, y: y + 4, class: 'dvx-ud-axis', 'text-anchor': 'end' } );
				tx.textContent = o.fmt( nice * g / 4 );
				root.appendChild( tx );
			}
			var step = Math.max( 1, Math.ceil( n / ( narrow ? 4 : 8 ) ) );
			o.labels.forEach( function ( lab, i ) {
				if ( i % step ) { return; }
				var tx = svg( 'text', { x: L + cw * i + cw / 2, y: H - 8, class: 'dvx-ud-axis', 'text-anchor': 'middle' } );
				tx.textContent = lab;
				root.appendChild( tx );
			} );
			if ( o.mode === 'line' ) {
				o.series.forEach( function ( s ) {
					var pts = o.labels.map( function ( _, i ) { return ( L + cw * i + cw / 2 ).toFixed( 1 ) + ',' + ( T + ph - ph * ( ( s.values[ i ] || 0 ) / nice ) ).toFixed( 1 ); } );
					root.appendChild( svg( 'polyline', { points: pts.join( ' ' ), fill: 'none', stroke: s.color, 'stroke-width': 2.2, 'stroke-linejoin': 'round' } ) );
				} );
			} else {
				o.labels.forEach( function ( _, i ) {
					var acc = 0;
					o.series.forEach( function ( s ) {
						var v = s.values[ i ] || 0;
						if ( ! v ) { return; }
						var h = ph * v / nice, yy = T + ph - ph * acc / nice - h;
						root.appendChild( svg( 'rect', { x: ( L + cw * i + cw * 0.14 ).toFixed( 1 ), y: yy.toFixed( 1 ), width: Math.max( 1, cw * 0.72 ).toFixed( 1 ), height: Math.max( 1, h ).toFixed( 1 ), rx: 2, fill: s.color } ) );
						acc += v;
					} );
				} );
			}
			o.labels.forEach( function ( lab, i ) {
				var hit = svg( 'rect', { x: L + cw * i, y: T, width: cw, height: ph, fill: 'transparent', class: 'dvx-ud-hit' } );
				var show = function ( e ) {
					tip.hidden = false; tip.textContent = '';
					tip.appendChild( el( 'strong', '', lab ) );
					o.series.forEach( function ( s ) {
						var v = s.values[ i ] || 0;
						if ( ! v ) { return; }
						var line = el( 'div', 'dvx-ud-tip-row' ), dot = el( 'span', 'dvx-ud-dot' );
						dot.style.background = s.color;
						line.appendChild( dot ); line.appendChild( document.createTextNode( s.name + ' ' + o.fmt( v ) ) );
						tip.appendChild( line );
					} );
					if ( o.series.length > 1 ) { tip.appendChild( el( 'div', 'dvx-ud-tip-total', self.t.total + ' ' + o.fmt( totals[ i ] ) ) ); }
					var box = host.getBoundingClientRect(), x = e.clientX - box.left + 14;
					if ( x + tip.offsetWidth > box.width ) { x = e.clientX - box.left - tip.offsetWidth - 14; }
					tip.style.left = Math.max( 0, x ) + 'px'; tip.style.top = Math.max( 0, e.clientY - box.top - 20 ) + 'px';
				};
				hit.addEventListener( 'mousemove', show );
				hit.addEventListener( 'click', show );
				hit.addEventListener( 'mouseleave', function () { tip.hidden = true; } );
				root.appendChild( hit );
			} );
			holder.appendChild( root );
		} );
	};

	App.prototype.seriesOf = function ( c ) {
		var self = this, st = c.st, tot = {}, byDay = {};
		c.rows.forEach( function ( x ) {
			var k = self.keyOf( st, x ), v = self.valOf( st, x );
			tot[ k ] = ( tot[ k ] || 0 ) + v;
			( byDay[ k ] = byDay[ k ] || {} )[ x[ 0 ] ] = ( byDay[ k ][ x[ 0 ] ] || 0 ) + v;
		} );
		var keys = Object.keys( tot ).sort( function ( a, b ) { return tot[ b ] - tot[ a ]; } );
		if ( keys.length > 7 ) {
			var rest = keys.slice( 6 ), other = {}, ot = 0;
			rest.forEach( function ( k ) { ot += tot[ k ]; Object.keys( byDay[ k ] ).forEach( function ( d ) { other[ d ] = ( other[ d ] || 0 ) + byDay[ k ][ d ]; } ); } );
			keys = keys.slice( 0, 6 ); keys.push( 'Other' ); tot.Other = ot; byDay.Other = other;
		}
		var days = [];
		for ( var i = 0; i < c.r.days; i++ ) { days.push( addDays( c.r.from, i ) ); }
		return { keys: keys, tot: tot, byDay: byDay, days: days };
	};

	App.prototype.fillChart = function ( body, c, sz ) {
		var self = this, t = this.t, st = c.st, s = this.seriesOf( c ), metric = st.metric, grand = 0;
		s.keys.forEach( function ( k ) { grand += s.tot[ k ]; } );
		body.appendChild( el( 'div', 'dvx-ud-w-sub', ( metric === 'cost' ? t.cost : ( metric === 'tokens' ? t.tokens : t.requests ) ) + ' · ' + dayLabel( c.r.from ) + ( c.r.days > 1 ? ' – ' + dayLabel( c.r.to ) : '' ) ) );
		if ( ! grand ) { this.empty( body ); return; }
		var wrap = el( 'div', 'dvx-ud-chartwrap dvx-ud-grow' );
		var items = s.keys.map( function ( k, i ) { return { name: self.labelOf( k, st.group ), value: s.tot[ k ], color: self.colorFor( k, i, st.group ) }; } );
		if ( st.chart === 'share' ) {
			wrap.appendChild( this.donutOf( items, metric ) );
		} else {
			this.drawSeries( wrap, {
				labels: s.days.map( dayLabel ),
				series: s.keys.map( function ( k, i ) { return { name: self.labelOf( k, st.group ), color: self.colorFor( k, i, st.group ), values: s.days.map( function ( d ) { return s.byDay[ k ][ d ] || 0; } ) }; } ),
				mode: st.chart === 'line' ? 'line' : 'stack',
				fmt: function ( v ) { return fmt( metric, v ); },
				h: sz.tall ? ( sz.wide ? 300 : 280 ) : ( sz.wide ? 220 : 180 )
			} );
		}
		if ( sz.tall && sz.wide ) {
			// Big: the chart with a ranked list beside it, then the summary numbers.
			var grid = el( 'div', 'dvx-ud-cols2' );
			grid.appendChild( wrap ); grid.appendChild( this.rankList( items, metric, grand ) );
			body.appendChild( grid );
		} else {
			body.appendChild( wrap );
			body.appendChild( this.legendOf( sz.wide || sz.tall ? items : items.slice( 0, 3 ), metric, grand ) );
		}
		if ( sz.tall ) { this.statFacts( body, c, metric, this.dailySeries( c, function ( x ) { return metric === 'cost' ? x[ 8 ] : ( metric === 'tokens' ? x[ 5 ] + x[ 6 ] : x[ 7 ] ); } ) ); }
	};
		App.prototype.legendOf = function ( items, metric, grand ) {
		var legend = el( 'ul', 'dvx-ud-legend' );
		items.forEach( function ( it ) {
			var li = el( 'li' ), dot = el( 'span', 'dvx-ud-dot' );
			dot.style.background = it.color;
			li.appendChild( dot );
			li.appendChild( el( 'span', 'dvx-ud-legend-name', it.name ) );
			li.appendChild( el( 'span', 'dvx-ud-legend-val', fmt( metric, it.value ) + ' · ' + Math.round( it.value / ( grand || 1 ) * 100 ) + '%' ) );
			legend.appendChild( li );
		} );
		return legend;
	};
	App.prototype.donutOf = function ( items, metric ) {
		var size = 220, rad = 80, C = 2 * Math.PI * rad, off = 0, grand = 0;
		items.forEach( function ( it ) { grand += it.value; } );
		var root = svg( 'svg', { viewBox: '0 0 ' + size + ' ' + size, class: 'dvx-ud-donut', role: 'img' } );
		root.appendChild( svg( 'circle', { cx: 110, cy: 110, r: rad, fill: 'none', stroke: 'rgba(255,255,255,.06)', 'stroke-width': 28 } ) );
		items.forEach( function ( it ) {
			var len = C * it.value / ( grand || 1 );
			root.appendChild( svg( 'circle', { cx: 110, cy: 110, r: rad, fill: 'none', stroke: it.color, 'stroke-width': 28, 'stroke-dasharray': len.toFixed( 2 ) + ' ' + ( C - len ).toFixed( 2 ), 'stroke-dashoffset': ( -off ).toFixed( 2 ), transform: 'rotate(-90 110 110)' } ) );
			off += len;
		} );
		var big = svg( 'text', { x: 110, y: 112, 'text-anchor': 'middle', class: 'dvx-ud-donut-big' } ); big.textContent = fmt( metric, grand );
		var sm = svg( 'text', { x: 110, y: 132, 'text-anchor': 'middle', class: 'dvx-ud-axis' } ); sm.textContent = this.t.total;
		root.appendChild( big ); root.appendChild( sm );
		return root;
	};

	// ── AI list widgets ────────────────────────────────────────────────────────
	App.prototype.fillLeader = function ( body, c, sz ) {
		var self = this, t = this.t, st = c.st, group = this.multi ? 'plugin' : 'feature', agg = {}, m = st.metric, grand = 0;
		c.rows.forEach( function ( x ) {
			var k = self.keyOf( st, x, group ), a = agg[ k ] = agg[ k ] || { pt: 0, ct: 0, n: 0, cost: 0 };
			a.pt += x[ 5 ]; a.ct += x[ 6 ]; a.n += x[ 7 ]; a.cost += x[ 8 ];
		} );
		var keys = Object.keys( agg ), valOf = function ( a ) { return m === 'cost' ? a.cost : ( m === 'tokens' ? a.pt + a.ct : a.n ); };
		keys.sort( function ( a, b ) { return valOf( agg[ b ] ) - valOf( agg[ a ] ); } );
		keys.forEach( function ( k ) { grand += valOf( agg[ k ] ); } );
		if ( ! keys.length ) { this.empty( body ); return; }
		if ( sz.tall && sz.wide ) {
			// Big: a donut of the shares beside a full table.
			var grid = el( 'div', 'dvx-ud-cols2 dvx-ud-cols2--side' ), left = el( 'div', 'dvx-ud-chartwrap' );
			left.appendChild( this.donutOf( keys.map( function ( k, i ) { return { name: self.labelOf( k, group ), value: valOf( agg[ k ] ), color: self.colorFor( k, i, group ) }; } ), m ) );
			grid.appendChild( left );
			grid.appendChild( this.table( [ { label: this.multi ? t.plugin : t.feature }, { label: t.tokens, cls: 'num lo' }, { label: t.requests, cls: 'num' }, { label: t.cost, cls: 'num' }, { label: '%', cls: 'num lo' } ], keys.map( function ( k, i ) {
				var a = agg[ k ]; return [ self.dotName( self.colorFor( k, i, group ), self.labelOf( k, group ) ), compact( a.pt + a.ct ), compact( a.n ), money( a.cost ), Math.round( valOf( a ) / ( grand || 1 ) * 100 ) + '%' ];
			} ) ) );
			body.appendChild( grid );
			return;
		}
		if ( ! sz.tall ) { keys = keys.slice( 0, sz.wide ? 6 : 4 ); }
		var max = valOf( agg[ keys[ 0 ] ] ) || 1, list = el( 'div', 'dvx-ud-leader' );
		keys.forEach( function ( k, i ) {
			var a = agg[ k ], row = el( 'div', 'dvx-ud-leader-row' ), color = self.colorFor( k, i, group );
			var name = el( 'div', 'dvx-ud-leader-name' ), dot = el( 'span', 'dvx-ud-dot' );
			dot.style.background = color; name.appendChild( dot ); name.appendChild( el( 'span', '', self.labelOf( k, group ) ) );
			var bar = el( 'div', 'dvx-ud-leader-bar' ), fill = el( 'span' );
			fill.style.width = ( valOf( a ) / max * 100 ) + '%'; fill.style.background = color; bar.appendChild( fill );
			var nums = el( 'div', 'dvx-ud-leader-nums' );
			if ( sz.tall || sz.wide ) {
				nums.appendChild( el( 'span', '', compact( a.pt + a.ct ) + ' ' + t.tokens.toLowerCase() ) );
				nums.appendChild( el( 'span', '', compact( a.n ) + ' ' + t.requests.toLowerCase() ) );
			}
			nums.appendChild( el( 'strong', '', fmt( m, valOf( a ) ) + ( sz.tall ? ' · ' + Math.round( valOf( a ) / ( grand || 1 ) * 100 ) + '%' : '' ) ) );
			row.appendChild( name ); row.appendChild( bar ); row.appendChild( nums );
			list.appendChild( row );
		} );
		body.appendChild( list );
	};
		App.prototype.fillModels = function ( body, c, sz ) {
		var self = this, t = this.t, agg = {}, m = c.st.metric;
		c.rows.forEach( function ( x ) {
			var k = x[ 3 ] || '?', a = agg[ k ] = agg[ k ] || { prov: x[ 4 ], n: 0, tok: 0, cost: 0 };
			a.n += x[ 7 ]; a.tok += x[ 5 ] + x[ 6 ]; a.cost += x[ 8 ];
		} );
		var keys = Object.keys( agg ).sort( function ( a, b ) { return m === 'cost' ? agg[ b ].cost - agg[ a ].cost : ( m === 'tokens' ? agg[ b ].tok - agg[ a ].tok : agg[ b ].n - agg[ a ].n ); } );
		if ( ! keys.length ) { this.empty( body ); return; }
		if ( sz.tall && sz.wide ) {
			body.appendChild( this.table( [ { label: t.model }, { label: t.provider, cls: 'lo' }, { label: t.requests, cls: 'num' }, { label: t.tokens, cls: 'num' }, { label: t.cost, cls: 'num' } ], keys.slice( 0, 14 ).map( function ( k, i ) {
				var a = agg[ k ]; return [ self.dotName( PALETTE[ i % PALETTE.length ], k ), a.prov, compact( a.n ), compact( a.tok ), money( a.cost ) ];
			} ) ) );
			return;
		}
		keys = keys.slice( 0, sz.tall ? ( sz.wide ? 14 : 12 ) : ( sz.wide ? 6 : 4 ) );
		var list = el( 'div', 'dvx-ud-list' );
		keys.forEach( function ( k ) {
			var a = agg[ k ], row = el( 'div', 'dvx-ud-list-row' ), left = el( 'div', 'dvx-ud-list-main' ), right = el( 'div', 'dvx-ud-list-side' );
			left.appendChild( el( 'strong', '', k ) ); left.appendChild( el( 'small', '', a.prov + ' · ' + compact( a.n ) + ' ' + t.requests.toLowerCase() ) );
			right.appendChild( el( 'strong', '', money( a.cost ) ) ); right.appendChild( el( 'small', '', compact( a.tok ) + ' ' + t.tokens.toLowerCase() ) );
			row.appendChild( left ); row.appendChild( right ); list.appendChild( row );
		} );
		body.appendChild( list );
	};
		App.prototype.fillProviders = function ( body, c, sz ) {
		var self = this, st = c.st, agg = {}, grand = 0;
		c.rows.forEach( function ( x ) { var k = x[ 4 ] || '?', v = self.valOf( st, x ); agg[ k ] = ( agg[ k ] || 0 ) + v; grand += v; } );
		var keys = Object.keys( agg ).sort( function ( a, b ) { return agg[ b ] - agg[ a ]; } );
		if ( ! grand ) { this.empty( body ); return; }
		var items = keys.map( function ( k, i ) { return { name: k, value: agg[ k ], color: PALETTE[ i % PALETTE.length ] }; } );
		var wrap = el( 'div', 'dvx-ud-chartwrap' ); wrap.appendChild( this.donutOf( items, st.metric ) );
		if ( sz.wide ) {
			var grid = el( 'div', 'dvx-ud-cols2 dvx-ud-cols2--even dvx-ud-cols2--panels' ), left = el( 'div', 'dvx-ud-col dvx-ud-panel' ), right = el( 'div', 'dvx-ud-col dvx-ud-panel' );
					left.appendChild( el( 'div', 'dvx-ud-w-sub', m.chart.title || '' ) ); this.fillPluginChart( left, m.chart, { tall: false, wide: false } );
					if ( hasAttn ) { right.appendChild( el( 'div', 'dvx-ud-w-sub', this.t.attention ) ); this.fillAttention( right, m.attention, { tall: true, wide: false } ); grid.appendChild( left ); grid.appendChild( right ); } else { grid.appendChild( left ); }
					body.appendChild( grid );
					if ( m.facts && m.facts.length ) { body.appendChild( el( 'div', 'dvx-ud-w-sub', this.t.status ) ); this.fillFacts( body, m.facts ); }
				} else {
			body.appendChild( wrap );
			body.appendChild( this.legendOf( sz.tall ? items : items.slice( 0, 2 ), st.metric, grand ) );
		}
	};
		App.prototype.fillWeekday = function ( body, c, sz ) {
		var self = this, st = c.st, names = [ 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat' ], vals = [ 0, 0, 0, 0, 0, 0, 0 ], total = 0;
		c.rows.forEach( function ( x ) { var v = self.valOf( st, x ); vals[ parse( x[ 0 ] ).getUTCDay() ] += v; total += v; } );
		if ( ! total ) { this.empty( body ); return; }
		var order = [ 1, 2, 3, 4, 5, 6, 0 ], host = el( 'div', 'dvx-ud-chartwrap dvx-ud-grow' ); body.appendChild( host );
		this.drawSeries( host, { labels: order.map( function ( i ) { return names[ i ]; } ), series: [ { name: this.t.total, color: '#4da3ff', values: order.map( function ( i ) { return vals[ i ]; } ) } ], mode: 'stack', fmt: function ( v ) { return fmt( st.metric, v ); }, h: sz.tall ? ( sz.wide ? 260 : 230 ) : ( sz.wide ? 170 : 130 ) } );
		var best = order.slice().sort( function ( a, b ) { return vals[ b ] - vals[ a ]; } )[ 0 ];
		if ( sz.wide || sz.tall ) {
			var g = el( 'div', 'dvx-ud-facts' ), add = function ( label, value ) { var f = el( 'div', 'dvx-ud-fact' ); f.appendChild( el( 'span', '', label ) ); f.appendChild( el( 'strong', '', value ) ); g.appendChild( f ); };
			add( this.t.busiest, names[ best ] + ' · ' + fmt( st.metric, vals[ best ] ) );
			if ( sz.tall ) { add( this.t.avgday, fmt( st.metric, total / 7 ) ); add( this.t.total, fmt( st.metric, total ) ); }
			body.appendChild( g );
		}
	};
		App.prototype.fillRecent = function ( body, sz ) {
		var self = this, t = this.t;
		if ( ! this.d.recent.length ) { this.empty( body ); return; }
		if ( sz.tall && sz.wide ) {
			body.appendChild( this.table( [ { label: t.when, cls: 'lo' }, { label: t.plugin }, { label: t.feature, cls: 'lo' }, { label: t.model, cls: 'wide' }, { label: t.tokens, cls: 'num' }, { label: t.cost, cls: 'num' } ], this.d.recent.map( function ( x ) {
				var pl = self.d.plugins[ x[ 1 ] ] || { color: '#64748b', short: x[ 1 ] };
				return [ x[ 0 ], self.dotName( pl.color, pl.short ), x[ 2 ], x[ 3 ], compact( x[ 4 ] ), x[ 5 ] === null ? '–' : money( x[ 5 ] ) ];
			} ) ) );
			return;
		}
		var list = el( 'div', 'dvx-ud-list' );
		this.d.recent.slice( 0, sz.tall ? 10 : ( sz.wide ? 6 : 4 ) ).forEach( function ( x ) {
			var pl = self.d.plugins[ x[ 1 ] ] || { color: '#64748b', short: x[ 1 ] }, row = el( 'div', 'dvx-ud-list-row' ), left = el( 'div', 'dvx-ud-list-main' ), right = el( 'div', 'dvx-ud-list-side' );
			var head = el( 'strong' ), dot = el( 'span', 'dvx-ud-dot' );
			dot.style.background = pl.color; head.appendChild( dot ); head.appendChild( document.createTextNode( ( self.multi ? pl.short + ' · ' : '' ) + x[ 2 ] ) );
			left.appendChild( head ); left.appendChild( el( 'small', '', x[ 3 ] + ' · ' + x[ 0 ] ) );
			right.appendChild( el( 'strong', '', x[ 5 ] === null ? '–' : money( x[ 5 ] ) ) ); right.appendChild( el( 'small', '', compact( x[ 4 ] ) + ' ' + t.tokens.toLowerCase() ) );
			row.appendChild( left ); row.appendChild( right ); list.appendChild( row );
		} );
		body.appendChild( list );
	};
		App.prototype.fillBudgets = function ( body ) {
		var self = this, t = this.t;
		if ( this.d.links.budget ) {
			var link = el( 'a', 'dvx-ud-link', t.setbudget ); link.href = this.d.links.budget;
			body.appendChild( link );
		}
		if ( ! this.d.limits.length ) { body.appendChild( el( 'p', 'dvx-ud-empty', t.nobudget ) ); return; }
		var wrap = el( 'div', 'dvx-ud-budgets' );
		this.d.limits.forEach( function ( l ) {
			var box = el( 'div', 'dvx-ud-budget' ), head = el( 'div', 'dvx-ud-budget-head' ), dot = el( 'span', 'dvx-ud-dot' );
			dot.style.background = l.color; head.appendChild( dot ); head.appendChild( el( 'strong', '', l.label ) );
			head.appendChild( el( 'small', '', ( l.mode === 'block' ? t.paused : t.warnonly ) + ' · ' + t.resets + ' ' + l.ends ) );
			box.appendChild( head );
			if ( l.limit > 0 ) {
				box.appendChild( self.meter( l.spent / l.limit, l.level, l.color ) );
				box.appendChild( el( 'div', 'dvx-ud-budget-line', money( l.spent ) + ' ' + t.of + ' ' + money( l.limit ) + ' · ' + Math.round( l.spent / l.limit * 100 ) + '%' ) );
			}
			if ( l.token_limit > 0 ) {
				box.appendChild( self.meter( l.tokens / l.token_limit, l.level, l.color ) );
				box.appendChild( el( 'div', 'dvx-ud-budget-line', compact( l.tokens ) + ' ' + t.of + ' ' + compact( l.token_limit ) + ' ' + t.tokens.toLowerCase() ) );
			}
			wrap.appendChild( box );
		} );
		body.appendChild( wrap );
	};
	App.prototype.fillBudgetLeft = function ( body, sz ) {
		var t = this.t, l = this.d.limits.filter( function ( x ) { return x.limit > 0; } )[ 0 ];
		if ( ! l ) { body.appendChild( el( 'p', 'dvx-ud-empty', t.nobudget ) ); return; }
		var left = Math.max( 0, l.limit - l.spent ), pct = Math.max( 0, Math.round( left / l.limit * 100 ) );
		var hero = el( 'div', 'dvx-ud-hero' ), main = el( 'div', 'dvx-ud-hero-main' );
		this.fillGauge( main, { value: pct + '%', max: 100, num: pct, sub: money( left ) + ' ' + t.left + ' ' + t.of + ' ' + money( l.limit ), tone: l.level === 'limit' ? 'bad' : ( l.level === 'warn' ? 'warn' : 'ok' ) } );
		hero.appendChild( main );
		if ( sz.wide || sz.tall ) { var side = el( 'div', 'dvx-ud-hero-side' ); this.fillBudgets( side ); hero.appendChild( side ); }
		body.appendChild( hero );
	};
		App.prototype.fillEfficiency = function ( body, c ) {
		var self = this, t = this.t, g = el( 'div', 'dvx-ud-facts' ), tot = c.tot, st = c.st;
		var add = function ( label, value ) { var f = el( 'div', 'dvx-ud-fact' ); f.appendChild( el( 'span', '', label ) ); f.appendChild( el( 'strong', '', value ) ); g.appendChild( f ); };
		add( t.avgtokens, tot.n ? compact( Math.round( ( tot.pt + tot.ct ) / tot.n ) ) : '–' );
		add( t.avgcost, tot.n ? money( tot.cost / tot.n ) : '–' );
		var perDay = {}; c.rows.forEach( function ( x ) { perDay[ x[ 0 ] ] = ( perDay[ x[ 0 ] ] || 0 ) + self.valOf( st, x ); } );
		var best = Object.keys( perDay ).sort( function ( a, b ) { return perDay[ b ] - perDay[ a ]; } )[ 0 ];
		add( t.busiest, best ? dayLabel( best ) + ' · ' + fmt( st.metric, perDay[ best ] ) : '–' );
		if ( this.multi ) {
			var byCost = {}, byReq = {};
			c.rows.forEach( function ( x ) { byCost[ x[ 1 ] ] = ( byCost[ x[ 1 ] ] || 0 ) + x[ 8 ]; byReq[ x[ 1 ] ] = ( byReq[ x[ 1 ] ] || 0 ) + x[ 7 ]; } );
			var mc = Object.keys( byCost ).sort( function ( a, b ) { return byCost[ b ] - byCost[ a ]; } )[ 0 ], mr = Object.keys( byReq ).sort( function ( a, b ) { return byReq[ b ] - byReq[ a ]; } )[ 0 ];
			add( t.usesmost, mc ? this.d.plugins[ mc ].short : '–' ); add( t.mostreq, mr ? this.d.plugins[ mr ].short : '–' );
		}
		var blocked = 0; Object.keys( this.d.blocked ).forEach( function ( k ) { if ( self.d.plugins[ k ] ) { blocked += self.d.blocked[ k ]; } } );
		add( t.blocked, String( blocked ) ); add( t.unpriced, String( tot.unpriced ) );
		body.appendChild( g );
	};

	// ── plugin and site widgets (from each plugin's dashboard model) ───────────
	/** Keep a big number on one line: shrink its font a little until it fits its tile (so 22,141,547 never breaks at a comma). */
	App.prototype.fitBig = function ( root ) {
		var run = function () {
			var list = root.querySelectorAll( '.dvx-ud-stat-big' ), i, e, box, size, guard;
			for ( i = 0; i < list.length; i++ ) {
				e = list[ i ]; box = e.closest( '.dvx-ud-kpi' ) || e.parentNode;
				if ( ! box || ! box.clientWidth ) { continue; }
				e.style.whiteSpace = 'nowrap'; e.style.fontSize = '';
				size = parseFloat( window.getComputedStyle( e ).fontSize ); guard = 0;
				while ( e.scrollWidth > box.clientWidth - 24 && size > 14 && guard++ < 30 ) { size -= 1; e.style.fontSize = size + 'px'; }
			}
		};
		window.requestAnimationFrame( run );
		if ( window.ResizeObserver && ! root.__dvxFit ) { root.__dvxFit = new window.ResizeObserver( function () { window.requestAnimationFrame( run ); } ); root.__dvxFit.observe( root ); }
	};

	App.prototype.fillKpis = function ( body, kpis, sz, m ) {
		var grid = el( 'div', 'dvx-ud-kpis' ), n = kpis.length;
		grid.style.setProperty( '--pw', String( n <= 4 ? n : ( n === 5 || n === 6 || n === 9 ? 3 : 4 ) ) );
		grid.style.setProperty( '--pn', String( n === 1 ? 1 : 2 ) );
		kpis.forEach( function ( k ) {
			var box = el( 'div', 'dvx-ud-kpi' + ( k.tone ? ' dvx-ud-kpi--' + k.tone : '' ) );
			if ( k.vtone ) { box.setAttribute( 'data-value-tone', k.vtone ); }
			box.appendChild( el( 'div', 'dvx-ud-kpi-label', k.label ) );
			var row = el( 'div', 'dvx-ud-stat-row' );
			row.appendChild( el( 'span', 'dvx-ud-stat-big', String( k.value ) ) );
			if ( k.delta !== null && k.delta !== undefined ) {
				var up = k.delta > 0, bad = k.inverse ? up : ! up;
				row.appendChild( el( 'span', 'dvx-ud-delta dvx-ud-delta--' + ( k.delta === 0 ? 'flat' : ( bad ? 'up' : 'down' ) ), ( up ? '▲ ' : ( k.delta < 0 ? '▼ ' : '' ) ) + Math.abs( k.delta ) + '%' ) );
			}
			box.appendChild( row );
			if ( k.sub ) { box.appendChild( el( 'div', 'dvx-ud-stat-sub', k.sub ) ); }
			if ( k.series && k.series.length > 1 && ( sz.tall || kpis.length <= 3 ) ) { box.appendChild( this.spark( k.series, sz.tall ) ); }
			grid.appendChild( box );
		}, this );
		body.appendChild( grid );
		this.fitBig( grid );
		// More room, more of the same plugin: what needs attention next to the numbers, then its chart and status when tall.
		if ( m ) {
			var hasChart = m.chart && m.chart.labels && m.chart.labels.length, hasAttn = m.attention && m.attention.length;
			if ( sz.tall && sz.wide && hasChart ) {
				// Big, with a chart: chart on one side, attention and status on the other.
				var grid = el( 'div', 'dvx-ud-cols2 dvx-ud-cols2--even' ), left = el( 'div', 'dvx-ud-col' ), right = el( 'div', 'dvx-ud-col' );
				if ( hasChart ) { left.appendChild( el( 'div', 'dvx-ud-w-sub', m.chart.title || '' ) ); this.fillPluginChart( left, m.chart, { tall: false, wide: false } ); }
				if ( hasAttn ) { right.appendChild( el( 'div', 'dvx-ud-w-sub', this.t.attention ) ); this.fillAttention( right, m.attention, { tall: true, wide: false } ); }
				if ( m.facts && m.facts.length ) { right.appendChild( el( 'div', 'dvx-ud-w-sub', this.t.status ) ); this.fillFacts( right, m.facts ); }
				grid.appendChild( left ); grid.appendChild( right ); body.appendChild( grid );
			} else {
				if ( sz.tall && sz.wide && m.facts && m.facts.length ) { body.appendChild( el( 'div', 'dvx-ud-w-sub', this.t.status ) ); this.fillFacts( body, m.facts ); }
				if ( sz.tall && hasAttn ) { body.appendChild( el( 'div', 'dvx-ud-w-sub', this.t.attention ) ); this.fillAttention( body, m.attention, { tall: false } ); }
				if ( sz.tall && hasChart ) { body.appendChild( el( 'div', 'dvx-ud-w-sub', m.chart.title || '' ) ); this.fillPluginChart( body, m.chart, { tall: false } ); }
			}
		}
	};
	App.prototype.spark = function ( series, big ) {
		var max = Math.max.apply( null, series ) || 1, W = 100, H = 24;
		var pts = series.map( function ( v, i ) { return ( i / ( series.length - 1 ) * W ).toFixed( 1 ) + ',' + ( H - 2 - ( v / max ) * ( H - 4 ) ).toFixed( 1 ); } );
		var s = svg( 'svg', { viewBox: '0 0 ' + W + ' ' + H, class: 'dvx-ud-spark' + ( big ? ' dvx-ud-spark--big' : '' ), preserveAspectRatio: 'none', 'aria-hidden': 'true' } );
		s.appendChild( svg( 'polygon', { points: '0,' + H + ' ' + pts.join( ' ' ) + ' ' + W + ',' + H, fill: 'rgba(77,163,255,.14)' } ) );
		s.appendChild( svg( 'polyline', { points: pts.join( ' ' ), fill: 'none', stroke: '#4da3ff', 'stroke-width': 1.6, 'vector-effect': 'non-scaling-stroke', 'stroke-linejoin': 'round' } ) );
		return s;
	};
	App.prototype.fillGauge = function ( body, g ) {
		var num = g.num !== undefined ? Number( g.num ) : Number( g.value ), max = Number( g.max ) || 100, tone = TONES[ g.tone ] || TONES.ok, R = 44, C = 2 * Math.PI * R;
		var wrap = el( 'div', 'dvx-ud-gauge' ), ring = el( 'div', 'dvx-ud-ring' ), s = svg( 'svg', { viewBox: '0 0 100 100', class: 'dvx-ud-gauge-svg', 'aria-hidden': 'true' } );
		s.appendChild( svg( 'circle', { cx: 50, cy: 50, r: R, fill: 'none', stroke: 'rgba(255,255,255,.08)', 'stroke-width': 8 } ) );
		s.appendChild( svg( 'circle', { cx: 50, cy: 50, r: R, fill: 'none', stroke: tone, 'stroke-width': 8, 'stroke-linecap': 'round', 'stroke-dasharray': ( C * Math.max( 0, Math.min( 1, ( num || 0 ) / max ) ) ).toFixed( 1 ) + ' ' + C.toFixed( 1 ), transform: 'rotate(-90 50 50)' } ) );
		ring.appendChild( s );
		ring.appendChild( el( 'span', 'dvx-ud-ring-num', String( g.value ) ) );
		wrap.appendChild( ring );
		var txt = el( 'div', 'dvx-ud-gauge-text' );
		if ( g.label ) { txt.appendChild( el( 'strong', '', String( g.label ) ) ); }
		if ( g.sub ) { txt.appendChild( el( 'span', 'dvx-ud-pill dvx-ud-pill--' + ( g.tone || 'ok' ), String( g.sub ) ) ); }
		if ( txt.children.length ) { wrap.appendChild( txt ); }
		body.appendChild( wrap );
	};
		App.prototype.fillAttention = function ( body, items, sz ) {
		var t = this.t;
		if ( sz.tall && sz.wide ) {
			var counts = { bad: 0, warn: 0, info: 0 }, g = el( 'div', 'dvx-ud-facts' );
			items.forEach( function ( a ) { var k = counts[ a.tone ] !== undefined ? a.tone : 'info'; counts[ k ]++; } );
			[ [ 'bad', t.problems ], [ 'warn', t.warnings ], [ 'info', t.hints ] ].forEach( function ( x ) {
				var f = el( 'div', 'dvx-ud-fact' ); f.appendChild( el( 'span', '', x[ 1 ] ) ); f.appendChild( el( 'strong', '', String( counts[ x[ 0 ] ] ) ) ); g.appendChild( f );
			} );
			body.appendChild( g );
		}
		var list = el( 'ul', 'dvx-ud-attn' ), mark = { bad: '!', warn: '!', info: 'i', setup: '›' };
		items.slice( 0, sz.tall ? 12 : 3 ).forEach( function ( a ) {
			var tone = a.tone || 'info', li = el( 'li', 'dvx-ud-attn-item dvx-ud-attn-item--' + tone ), ic = el( 'span', 'dvx-ud-attn-ico', mark[ tone ] || 'i' );
			ic.setAttribute( 'aria-hidden', 'true' ); ic.style.setProperty( '--tone', TONES[ tone ] || TONES.info );
			li.appendChild( ic );
			li.appendChild( el( 'span', 'dvx-ud-attn-text', a.text || '' ) );
			if ( a.url ) { var l = el( 'a', 'dvx-ud-cta', a.cta || '›' ); l.href = a.url; li.appendChild( l ); }
			list.appendChild( li );
		} );
		body.appendChild( list );
	};
		App.prototype.fillFacts = function ( body, facts ) {
		var list = el( 'div', 'dvx-ud-facts-list' );
		facts.forEach( function ( f ) {
			var row = el( 'div', 'dvx-ud-fact-row' );
			row.appendChild( el( 'span', '', f.label ) );
			row.appendChild( el( 'strong', 'dvx-ud-fact-val dvx-ud-fact-val--' + ( f.tone || 'off' ), String( f.value ) ) );
			list.appendChild( row );
		} );
		body.appendChild( list );
	};
	App.prototype.fillSetup = function ( body, st ) {
		body.appendChild( el( 'p', 'dvx-ud-setup', st.text || '' ) );
		if ( st.url ) { var a = el( 'a', 'dvx-ud-cta', st.cta || '›' ); a.href = st.url; body.appendChild( a ); }
	};
	App.prototype.fillPluginChart = function ( body, ch, sz ) {
		var wrap = el( 'div', 'dvx-ud-chartwrap dvx-ud-grow' ), series = ch.series || [];
		this.drawSeries( wrap, {
			labels: ch.labels,
			series: series.map( function ( x, i ) { return { name: x.name, color: x.color || PALETTE[ i % PALETTE.length ], values: ( x.values || [] ).map( Number ) }; } ),
			mode: series.length > 1 ? 'stack' : 'line',
			fmt: compact,
			h: sz.tall ? ( sz.wide ? 280 : 260 ) : ( sz.wide ? 210 : 170 )
		} );
		var legend = null;
		if ( series.length > 1 ) {
			legend = el( 'ul', 'dvx-ud-legend' );
			series.forEach( function ( x, i ) {
				var li = el( 'li' ), dot = el( 'span', 'dvx-ud-dot' ); dot.style.background = x.color || PALETTE[ i % PALETTE.length ];
				li.appendChild( dot ); li.appendChild( el( 'span', 'dvx-ud-legend-name', x.name ) );
				var tot = ( x.values || [] ).reduce( function ( a, b ) { return a + Number( b ); }, 0 );
				if ( sz.tall ) { li.appendChild( el( 'span', 'dvx-ud-legend-val', compact( tot ) ) ); }
				legend.appendChild( li );
			} );
		}
		if ( sz.tall && sz.wide && legend ) {
			legend.classList.add( 'dvx-ud-legend--col' );
			var grid = el( 'div', 'dvx-ud-cols2' ); grid.appendChild( wrap ); grid.appendChild( legend ); body.appendChild( grid );
		} else {
			body.appendChild( wrap );
			if ( legend ) { body.appendChild( legend ); }
		}
	};

	/** A short summary of another page of the plugin: a few numbers and a button to the full details. */
	App.prototype.fillSummary = function ( body, sm, sz ) {
		this.fillKpis( body, sm.items, { tall: false, wide: sz.wide }, null );
		if ( sm.url ) { var a = el( 'a', 'dvx-ud-cta dvx-ud-cta--lg', sm.cta || '›' ); a.href = sm.url; var w2 = el( 'div', 'dvx-ud-actions' ); w2.appendChild( a ); body.appendChild( w2 ); }
	};
	/** A plain list of rows: a label (a link when it has an address), a small line under it, and a value on the right. */
	App.prototype.fillList = function ( body, ls, sz ) {
		var items = ls.items || [];
		if ( ! items.length ) { body.appendChild( el( 'p', 'dvx-ud-setup', ls.empty || '' ) ); return; }
		var list = el( 'div', 'dvx-ud-list' );
		items.slice( 0, sz.tall ? 10 : 5 ).forEach( function ( x ) {
			var row = el( 'div', 'dvx-ud-list-row' ), left = el( 'div', 'dvx-ud-list-main' ), right = el( 'div', 'dvx-ud-list-side' ), head;
			if ( x.url ) { head = el( 'a', 'dvx-ud-link', x.label ); head.href = x.url; head = ( function ( h ) { var s2 = el( 'strong' ); s2.appendChild( h ); return s2; } )( head ); } else { head = el( 'strong', '', x.label ); }
			left.appendChild( head ); if ( x.sub ) { left.appendChild( el( 'small', '', x.sub ) ); }
			if ( x.value !== undefined && x.value !== null && x.value !== '' ) { right.appendChild( el( 'span', 'dvx-ud-pill' + ( x.tone ? ' dvx-ud-pill--' + x.tone : '' ), String( x.value ) ) ); }
			row.appendChild( left ); row.appendChild( right ); list.appendChild( row );
		} );
		body.appendChild( list );
		if ( ls.url ) { var a = el( 'a', 'dvx-ud-cta', ls.cta || '›' ); a.href = ls.url; body.appendChild( a ); }
	};
	/**
	 * A world map: every country is shaded by its value (visitors, views...). The country shapes come from one JSON file (mp.src, code => { n, d }),
	 * fetched once and kept. Hover shows the name and the number; a click goes to mp.url with the country added, when the model has one.
	 */
	App.prototype.fillMap = function ( body, mp, sz ) {
		var wrap = el( 'div', 'dvx-ud-map' ), stage = el( 'div', 'dvx-ud-map-stage' ), tip = el( 'div', 'dvx-ud-map-tip' ), side = el( 'div', 'dvx-ud-map-side' );
		var rows = ( mp.countries || [] ).slice(), max = 0, byCode = {};
		rows.forEach( function ( r ) { byCode[ r.code ] = r; if ( r.value > max ) { max = r.value; } } );
		tip.hidden = true;
		stage.appendChild( tip ); wrap.appendChild( stage );
		if ( ! rows.length ) { stage.appendChild( el( 'p', 'dvx-ud-setup', mp.empty || '' ) ); }
		var draw = function ( shapes ) {
			var ns = 'http://www.w3.org/2000/svg', svg = document.createElementNS( ns, 'svg' );
			svg.setAttribute( 'viewBox', '0 0 900 441' ); svg.setAttribute( 'class', 'dvx-ud-map-svg' ); svg.setAttribute( 'role', 'img' ); svg.setAttribute( 'aria-label', mp.title || '' );
			Object.keys( shapes ).forEach( function ( code ) {
				var sh = shapes[ code ], path = document.createElementNS( ns, 'path' ), r = byCode[ code ];
				path.setAttribute( 'd', sh.d ); path.setAttribute( 'data-code', code );
				if ( r && max > 0 ) {
					var k = Math.max( 0.18, Math.sqrt( r.value / max ) );
					path.setAttribute( 'class', 'dvx-ud-map-c is-on' ); path.style.fill = 'rgba(77,163,255,' + k.toFixed( 2 ) + ')';
				} else { path.setAttribute( 'class', 'dvx-ud-map-c' ); }
				var show = function ( ev ) {
					var box = stage.getBoundingClientRect(), x = ev.clientX - box.left, y = ev.clientY - box.top;
					tip.textContent = ''; tip.appendChild( el( 'strong', '', sh.n ) ); tip.appendChild( el( 'span', '', r ? r.label : ( mp.none || '0' ) ) );
					tip.hidden = false; tip.style.left = Math.min( Math.max( x, 60 ), box.width - 60 ) + 'px'; tip.style.top = ( y - 10 ) + 'px';
				};
				path.addEventListener( 'mousemove', show ); path.addEventListener( 'mouseenter', show );
				path.addEventListener( 'mouseleave', function () { tip.hidden = true; } );
				if ( mp.url && r ) { path.addEventListener( 'click', function () { window.location.href = mp.url + ( mp.url.indexOf( '?' ) > -1 ? '&' : '?' ) + 'country=' + code; } ); path.style.cursor = 'pointer'; }
				svg.appendChild( path );
			} );
			stage.insertBefore( svg, tip );
		};
		if ( rows.length && mp.src ) {
			if ( ! App._mapShapes ) { App._mapShapes = window.fetch( mp.src, { credentials: 'same-origin' } ).then( function ( r ) { return r.json(); } ); }
			App._mapShapes.then( draw ).catch( function () { stage.appendChild( el( 'p', 'dvx-ud-setup', mp.empty || '' ) ); App._mapShapes = null; } );
		}
		if ( rows.length ) {
			var top = rows.slice().sort( function ( a, b ) { return b.value - a.value; } ).slice( 0, sz.tall ? 8 : 5 ), list = el( 'ol', 'dvx-ud-map-top' );
			top.forEach( function ( r ) {
				var li = el( 'li' ), bar = el( 'span', 'dvx-ud-map-bar' ), fill = el( 'i' );
				fill.style.width = ( max ? Math.max( 3, Math.round( r.value / max * 100 ) ) : 0 ) + '%'; bar.appendChild( fill );
				li.appendChild( el( 'strong', '', r.name ) ); li.appendChild( el( 'em', '', r.label ) ); li.appendChild( bar ); list.appendChild( li );
			} );
			side.appendChild( list ); wrap.appendChild( side );
		}
		body.appendChild( wrap );
		if ( mp.url ) { var a = el( 'a', 'dvx-ud-cta', mp.cta || '›' ); a.href = mp.url; body.appendChild( a ); }
	};
	/** Shortcuts: real buttons to the pages of the plugin. */
	App.prototype.fillActions = function ( body, actions ) {
		var wrap = el( 'div', 'dvx-ud-actions' );
		actions.forEach( function ( a ) {
			var b = el( a.id ? 'button' : 'a', 'dvx-ud-cta dvx-ud-cta--lg' + ( a.primary ? ' dvx-ud-cta--primary' : '' ), a.label );
			if ( a.id ) { b.id = a.id; b.type = 'button'; } else { b.href = a.url; }
			wrap.appendChild( b );
		} );
		body.appendChild( wrap );
	};
	/** A code example with a copy button (for plugins that give developers something to paste). */
	App.prototype.fillCode = function ( body, cd, sz ) {
		var t = this.t, box = el( 'div', 'dvx-ud-code' ), pre = el( 'pre' ), code = el( 'code', '', cd.code ), btn = el( 'button', 'dvx-ud-code-copy', t.copy );
		pre.appendChild( code ); box.appendChild( pre );
		btn.type = 'button';
		btn.addEventListener( 'click', function () {
			var done = function () { btn.textContent = t.copied; window.setTimeout( function () { btn.textContent = t.copy; }, 1500 ); };
			if ( navigator.clipboard && navigator.clipboard.writeText ) { navigator.clipboard.writeText( cd.code ).then( done, function () {} ); }
		} );
		box.appendChild( btn );
		body.appendChild( box );
		if ( cd.note ) {
			var p = el( 'p', 'dvx-ud-setup', cd.note );
			if ( cd.url ) { var a = el( 'a', 'dvx-ud-link', ' ' + ( cd.cta || '›' ) ); a.href = cd.url; p.appendChild( a ); }
			body.appendChild( p );
		}
	};

	// ── boot ───────────────────────────────────────────────────────────────────
	function boot() {
		document.querySelectorAll( '[data-dvx-usage-dashboard]' ).forEach( function ( host ) {
			if ( host._dvxUsage ) { return; }
			var json = host.querySelector( '.dvx-ud-data' ), root = host.querySelector( '.dvx-ud-root' );
			if ( ! json || ! root ) { return; }
			try { host._dvxUsage = new App( root, JSON.parse( json.textContent ) ); } catch ( e ) { root.textContent = ''; }
		} );
		document.querySelectorAll( '[data-dvx-usage-budget]' ).forEach( function ( host ) {
			if ( host._dvxBudget ) { return; }
			host._dvxBudget = true;
			var sel = host.querySelector( '#dvx-ub-scope' );
			if ( sel ) {
				var apply = function () {
					host.querySelectorAll( '.dvx-ub-scope-panel' ).forEach( function ( p ) { p.hidden = p.getAttribute( 'data-scope' ) !== sel.value; } );
				};
				sel.addEventListener( 'change', apply );
				apply();
			}
			ubDropdowns( host );
			ubRules( host );
			ubRows( host );
			ubNotify( host );
		} );
	}

	/** Address and chat ID fields: one per line, the field grows with its text. */
	function ubRows( host ) {
		var grow = function ( ta ) { ta.style.height = 'auto'; ta.style.height = Math.max( 64, ta.scrollHeight + 2 ) + 'px'; };
		[].forEach.call( host.querySelectorAll( '.dvx-ub-lines' ), grow );
		host.addEventListener( 'input', function ( e ) { if ( e.target.classList && e.target.classList.contains( 'dvx-ub-lines' ) ) { grow( e.target ); } } );
	}

	/** The Test buttons of the notifications: token, e-mail, Telegram. They use what is typed, so nothing has to be saved first. */
	function ubNotify( host ) {
		host.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-dvx-test]' );
			if ( ! b ) { return; }
			var card = b.closest( '.dvs-settings-card' ), cfg = card.querySelector( '[data-dvx-notify]' ), kind = b.getAttribute( 'data-dvx-test' ), out = card.querySelector( '.dvx-ub-test-out' ), dot = card.querySelector( '.dvx-ub-dot' );
			if ( ! cfg ) { return; }
			var vals = function ( k ) { var ta = card.querySelector( '.dvx-ub-lines[data-dvx-rows="' + k + '"]' ); return ta ? ta.value.split( /[\s,;]+/ ).filter( Boolean ).join( ',' ) : ''; };
			var tok = card.querySelector( '[name="telegram_token"]' ), body = new URLSearchParams();
			body.set( 'action', 'davix_usage_test_' + kind ); body.set( '_ajax_nonce', cfg.getAttribute( 'data-nonce' ) ); body.set( 'to', vals( 'email' ) ); body.set( 'chats', vals( 'chat' ) ); body.set( 'token', tok ? tok.value.trim() : '' );
			b.disabled = true; out.textContent = '…'; out.className = 'dvx-ub-test-out';
			window.fetch( cfg.getAttribute( 'data-url' ), { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( r ) { return r.json(); } ).then( function ( j ) {
				out.textContent = ( j.data && j.data.message ) || ''; out.classList.add( j.success ? 'is-ok' : 'is-bad' );
				if ( kind === 'token' && dot ) { dot.className = 'dvx-ub-dot ' + ( j.success ? 'is-ok' : 'is-bad' ); }
			} ).catch( function () { out.textContent = 'The request failed.'; out.classList.add( 'is-bad' ); } ).then( function () { b.disabled = false; } );
		} );
	}

	/** Open a menu where it fits: fixed to the window (so no panel can cut it off), below its button or above it, whichever has more room, as tall as the free space allows. */
	function ubPlace( list, anchor ) {
		var set = function ( k, v ) { list.style.setProperty( k, v, 'important' ); };
		list.classList.remove( 'is-up' ); list.style.maxHeight = '';
		set( 'position', 'fixed' ); set( 'right', 'auto' ); set( 'width', '' );
		var r = anchor.getBoundingClientRect(), bar = document.getElementById( 'wpadminbar' ), top = bar ? Math.max( 0, bar.getBoundingClientRect().bottom ) : 0;
		var isSelect = list.parentNode && list.parentNode.classList.contains( 'dvx-dd' );
		if ( isSelect ) { set( 'width', r.width + 'px' ); }
		var w = list.offsetWidth, end = list.parentNode && list.parentNode.classList.contains( 'dvx-ub-anchor--end' );
		var left = end ? r.right - w : r.left;
		left = Math.max( 8, Math.min( left, window.innerWidth - w - 8 ) );
		set( 'left', left + 'px' );
		var below = window.innerHeight - r.bottom - 14, above = r.top - top - 14;
		var need = Math.min( list.scrollHeight, 340 ) + 4, up = below < need && above > below, room = up ? above : below;
		list.style.maxHeight = Math.max( 90, Math.min( 340, room ) ) + 'px';
		if ( up ) { set( 'top', 'auto' ); set( 'bottom', ( window.innerHeight - r.top + 6 ) + 'px' ); } else { set( 'bottom', 'auto' ); set( 'top', ( r.bottom + 6 ) + 'px' ); }
		list.classList.toggle( 'is-up', up );
	}
	var ubPlaced = null;
	function ubTrack( list, anchor ) { ubPlaced = { list: list, anchor: anchor }; ubPlace( list, anchor ); }
	function ubUntrack( list ) { if ( ubPlaced && ubPlaced.list === list ) { ubPlaced = null; } }
	[ 'scroll', 'resize' ].forEach( function ( ev ) { window.addEventListener( ev, function () { if ( ubPlaced && ubPlaced.list.isConnected ) { ubPlace( ubPlaced.list, ubPlaced.anchor ); } }, true ); } );

	/* ── Budget page: brand drop-downs in place of the browser's selects ─────────────────────────── */
	var ubOpen = null;
	function ubClose() {
		if ( ubOpen ) { ubUntrack( ubOpen.querySelector( '.dvx-dd-list' ) ); ubOpen.classList.remove( 'is-open' ); var b = ubOpen.querySelector( '.dvx-dd-btn' ); if ( b ) { b.setAttribute( 'aria-expanded', 'false' ); } ubOpen = null; }
	}
	document.addEventListener( 'click', function ( e ) { if ( ubOpen && ! ubOpen.contains( e.target ) ) { ubClose(); } } );
	document.addEventListener( 'keydown', function ( e ) { if ( e.key === 'Escape' ) { ubClose(); } } );

	function ubDropdowns( host ) {
		host.querySelectorAll( 'select' ).forEach( function ( select ) {
			if ( select._dvxDd ) { return; }
			select._dvxDd = true;
			var wrap = document.createElement( 'div' ), btn = document.createElement( 'button' ), list = document.createElement( 'ul' );
			wrap.className = 'dvx-dd'; btn.type = 'button'; btn.className = 'dvx-dd-btn'; btn.setAttribute( 'aria-haspopup', 'listbox' ); btn.setAttribute( 'aria-expanded', 'false' );
			list.className = 'dvx-dd-list'; list.setAttribute( 'role', 'listbox' );
			select.parentNode.insertBefore( wrap, select );
			wrap.appendChild( select ); wrap.appendChild( btn ); wrap.appendChild( list );
			select.classList.add( 'dvx-dd-native' ); select.tabIndex = -1; select.setAttribute( 'aria-hidden', 'true' );
			var items = [];
			Array.prototype.forEach.call( select.options, function ( o ) {
				var li = document.createElement( 'li' );
				li.setAttribute( 'role', 'option' ); li.textContent = o.textContent; li.dataset.value = o.value; li.tabIndex = -1;
				li.addEventListener( 'click', function () { choose( o.value ); ubClose(); btn.focus(); } );
				list.appendChild( li ); items.push( li );
			} );
			var sync = function () {
				var cur = select.options[ select.selectedIndex ];
				btn.textContent = cur ? cur.textContent : '';
				items.forEach( function ( li ) { var on = li.dataset.value === select.value; li.classList.toggle( 'is-on', on ); li.setAttribute( 'aria-selected', on ? 'true' : 'false' ); } );
			};
			var choose = function ( v ) { select.value = v; select.dispatchEvent( new Event( 'change', { bubbles: true } ) ); sync(); };
			var openIt = function () {
				if ( ubOpen === wrap ) { ubClose(); return; }
				ubClose(); wrap.classList.add( 'is-open' ); btn.setAttribute( 'aria-expanded', 'true' ); ubOpen = wrap;
				ubTrack( list, btn ); var on = list.querySelector( '.is-on' ) || list.firstChild; if ( on ) { list.scrollTop = Math.max( 0, on.offsetTop - 40 ); }
			};
			btn.addEventListener( 'click', openIt );
			btn.addEventListener( 'keydown', function ( e ) {
				if ( e.key !== 'ArrowDown' && e.key !== 'ArrowUp' ) { return; }
				e.preventDefault();
				var idx = Math.max( 0, select.selectedIndex ) + ( e.key === 'ArrowDown' ? 1 : -1 );
				if ( idx >= 0 && idx < select.options.length ) { choose( select.options[ idx ].value ); }
			} );
			select.addEventListener( 'change', sync );
			sync();
		} );
	}

	/* ── Budget page: add and remove plugins and kinds of request ───────────────────────────────── */
	function ubRules( host ) {
		var menu = null;
		var closeMenu = function () { if ( menu ) { ubUntrack( menu.el ); menu.btn.setAttribute( 'aria-expanded', 'false' ); menu.el.remove(); menu = null; } };
		document.addEventListener( 'click', function ( e ) { if ( menu && ! menu.el.contains( e.target ) && e.target !== menu.btn ) { closeMenu(); } } );
		document.addEventListener( 'keydown', function ( e ) { if ( e.key === 'Escape' ) { closeMenu(); } } );

		var show = function ( el, on ) {
			el.hidden = ! on;
			if ( on ) { el.style.removeProperty( 'display' ); } else { el.style.setProperty( 'display', 'none', 'important' ); }
		};
		var setRow = function ( row, on ) {
			show( row, on );
			row.querySelectorAll( 'input' ).forEach( function ( i ) { i.disabled = ! on; if ( ! on && i.type === 'number' ) { i.value = ''; } } );
		};
		var setPlugin = function ( box, on ) {
			show( box, on );
			var flag = box.querySelector( '[data-dvx-on]' );
			if ( flag ) { flag.value = on ? '1' : '0'; }
			if ( ! on ) { box.querySelectorAll( '[data-dvx-req]' ).forEach( function ( r ) { setRow( r, false ); } ); }
		};
		var candidates = function ( kind, btn ) {
			if ( kind === 'plugin' ) { return Array.prototype.filter.call( host.querySelectorAll( '.dvx-ub-plugin' ), function ( b ) { return b.hidden; } ); }
			var box = btn.closest( '.dvx-ub-plugin' );
			return Array.prototype.filter.call( box.querySelectorAll( '[data-dvx-req]' ), function ( r ) { return r.hidden; } );
		};
		var refresh = function () {
			host.querySelectorAll( '.dvx-ub-add' ).forEach( function ( b ) { b.classList.toggle( 'is-empty', candidates( b.getAttribute( 'data-dvx-add' ), b ).length === 0 ); } );
		};

		host.addEventListener( 'click', function ( e ) {
			var add = e.target.closest( '.dvx-ub-add' ), rm = e.target.closest( '.dvx-ub-x' );
			if ( rm ) {
				if ( rm.getAttribute( 'data-dvx-remove' ) === 'plugin' ) { setPlugin( rm.closest( '.dvx-ub-plugin' ), false ); } else { setRow( rm.closest( '[data-dvx-req]' ), false ); }
				refresh(); return;
			}
			if ( ! add ) { return; }
			e.preventDefault();
			if ( menu && menu.btn === add ) { closeMenu(); return; }
			closeMenu();
			var kind = add.getAttribute( 'data-dvx-add' ), list = candidates( kind, add ), el = document.createElement( 'ul' );
			el.className = 'dvx-dd-list dvx-ub-menu is-open'; el.setAttribute( 'role', 'listbox' );
			if ( ! list.length ) {
				var none = document.createElement( 'li' ); none.className = 'is-note'; none.textContent = kind === 'plugin' ? 'Every plugin is added.' : 'Every kind of request is added.'; el.appendChild( none );
			}
			list.forEach( function ( item ) {
				var li = document.createElement( 'li' ); li.setAttribute( 'role', 'option' ); li.textContent = item.getAttribute( 'data-label' );
				li.addEventListener( 'click', function () {
					if ( kind === 'plugin' ) { setPlugin( item, true ); item.scrollIntoView( { behavior: 'smooth', block: 'nearest' } ); } else { setRow( item, true ); var f = item.querySelector( 'input[type=number]' ); if ( f ) { f.focus(); } }
					closeMenu(); refresh();
				} );
				el.appendChild( li );
			} );
			add.setAttribute( 'aria-expanded', 'true' );
			add.parentNode.appendChild( el );
			menu = { el: el, btn: add };
			ubTrack( el, add );
		} );
		host.querySelectorAll( '.dvx-ub-plugin[hidden], [data-dvx-req][hidden]' ).forEach( function ( el ) { show( el, false ); } );
		refresh();
	}
	if ( document.readyState === 'loading' ) { document.addEventListener( 'DOMContentLoaded', boot ); } else { boot(); }
}() );
