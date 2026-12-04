/*
 * Minimal QR code encoder (byte mode, error correction level M) that returns a round-style SVG.
 * Follows ISO/IEC 18004, after Project Nayuki's reference implementation (MIT).
 * Loaded on demand by share.js. Usage: window.otvQR( text ) -> '<svg ...>'.
 */
( function () {
	'use strict';

	var ECC = [ -1, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24, 28, 28, 26, 26, 26, 26, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28 ];
	var BLOCKS = [ -1, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10, 10, 11, 13, 14, 16, 17, 17, 18, 20, 21, 23, 25, 26, 28, 29, 31, 33, 35, 37, 38, 40, 43, 45, 47, 49 ];

	function bit( x, i ) { return ( ( x >>> i ) & 1 ) !== 0; }

	function rawModules( v ) {
		var r = ( 16 * v + 128 ) * v + 64;
		if ( v >= 2 ) {
			var n = Math.floor( v / 7 ) + 2;
			r -= ( 25 * n - 10 ) * n - 55;
			if ( v >= 7 ) { r -= 36; }
		}
		return r;
	}
	function dataCodewords( v ) { return Math.floor( rawModules( v ) / 8 ) - ECC[ v ] * BLOCKS[ v ]; }

	function gmul( x, y ) {
		var z = 0;
		for ( var i = 7; i >= 0; i-- ) {
			z = ( z << 1 ) ^ ( ( z >>> 7 ) * 0x11D );
			z ^= ( ( y >>> i ) & 1 ) * x;
		}
		return z & 0xFF;
	}
	function rsDivisor( deg ) {
		var r = [], root = 1, i, j;
		for ( i = 0; i < deg - 1; i++ ) { r.push( 0 ); }
		r.push( 1 );
		for ( i = 0; i < deg; i++ ) {
			for ( j = 0; j < r.length; j++ ) {
				r[ j ] = gmul( r[ j ], root );
				if ( j + 1 < r.length ) { r[ j ] ^= r[ j + 1 ]; }
			}
			root = gmul( root, 2 );
		}
		return r;
	}
	function rsRemainder( data, div ) {
		var r = div.map( function () { return 0; } );
		data.forEach( function ( b ) {
			var f = b ^ r.shift();
			r.push( 0 );
			div.forEach( function ( c, i ) { r[ i ] ^= gmul( c, f ); } );
		} );
		return r;
	}

	function utf8( s ) {
		var out = [], e = unescape( encodeURIComponent( s ) );
		for ( var i = 0; i < e.length; i++ ) { out.push( e.charCodeAt( i ) ); }
		return out;
	}

	function encode( text ) {
		var bytes = utf8( text ), v, i, j;
		for ( v = 1; v <= 40; v++ ) {
			if ( 4 + ( v <= 9 ? 8 : 16 ) + bytes.length * 8 <= dataCodewords( v ) * 8 ) { break; }
		}
		if ( v > 40 ) { return ''; }

		/* Data bits. */
		var bits = [];
		var put = function ( val, len ) { for ( var k = len - 1; k >= 0; k-- ) { bits.push( ( val >>> k ) & 1 ); } };
		put( 4, 4 );
		put( bytes.length, v <= 9 ? 8 : 16 );
		bytes.forEach( function ( b ) { put( b, 8 ); } );
		var cap = dataCodewords( v ) * 8;
		put( 0, Math.min( 4, cap - bits.length ) );
		put( 0, ( 8 - bits.length % 8 ) % 8 );
		for ( var pad = 0xEC; bits.length < cap; pad ^= 0xEC ^ 0x11 ) { put( pad, 8 ); }
		var data = [];
		for ( i = 0; i < bits.length; i += 8 ) {
			var b = 0;
			for ( j = 0; j < 8; j++ ) { b = ( b << 1 ) | bits[ i + j ]; }
			data.push( b );
		}

		/* Error correction and interleaving. */
		var nb = BLOCKS[ v ], el = ECC[ v ], raw = Math.floor( rawModules( v ) / 8 );
		var nShort = nb - raw % nb, shortLen = Math.floor( raw / nb ), div = rsDivisor( el ), blocks = [], k = 0;
		for ( i = 0; i < nb; i++ ) {
			var dat = data.slice( k, k + shortLen - el + ( i < nShort ? 0 : 1 ) );
			k += dat.length;
			var ecc = rsRemainder( dat, div );
			if ( i < nShort ) { dat.push( 0 ); }
			blocks.push( dat.concat( ecc ) );
		}
		var all = [];
		for ( i = 0; i < blocks[ 0 ].length; i++ ) {
			for ( j = 0; j < blocks.length; j++ ) {
				if ( i !== shortLen - el || j >= nShort ) { all.push( blocks[ j ][ i ] ); }
			}
		}

		/* Matrix. */
		var size = v * 4 + 17, mod = [], fn = [];
		for ( i = 0; i < size; i++ ) { mod.push( new Array( size ).fill( false ) ); fn.push( new Array( size ).fill( false ) ); }
		var set = function ( x, y, d ) { mod[ y ][ x ] = d; fn[ y ][ x ] = true; };

		for ( i = 0; i < size; i++ ) { set( 6, i, i % 2 === 0 ); set( i, 6, i % 2 === 0 ); }
		[ [ 3, 3 ], [ size - 4, 3 ], [ 3, size - 4 ] ].forEach( function ( c ) {
			for ( var dy = -4; dy <= 4; dy++ ) {
				for ( var dx = -4; dx <= 4; dx++ ) {
					var d = Math.max( Math.abs( dx ), Math.abs( dy ) ), x = c[ 0 ] + dx, y = c[ 1 ] + dy;
					if ( x >= 0 && x < size && y >= 0 && y < size ) { set( x, y, d !== 2 && d !== 4 ); }
				}
			}
		} );
		var al = [];
		if ( v > 1 ) {
			var na = Math.floor( v / 7 ) + 2, step = v === 32 ? 26 : Math.ceil( ( v * 4 + 4 ) / ( na * 2 - 2 ) ) * 2;
			al = [ 6 ];
			for ( var p = size - 7; al.length < na; p -= step ) { al.splice( 1, 0, p ); }
		}
		al.forEach( function ( ay, ai ) {
			al.forEach( function ( ax, aj ) {
				var last = al.length - 1;
				if ( ( ai === 0 && aj === 0 ) || ( ai === 0 && aj === last ) || ( ai === last && aj === 0 ) ) { return; }
				for ( var dy = -2; dy <= 2; dy++ ) {
					for ( var dx = -2; dx <= 2; dx++ ) { set( ax + dx, ay + dy, Math.max( Math.abs( dx ), Math.abs( dy ) ) !== 1 ); }
				}
			} );
		} );
		var format = function ( mask ) {
			var d = mask, r = d, f, q; /* level M = 0b00 */
			for ( q = 0; q < 10; q++ ) { r = ( r << 1 ) ^ ( ( r >>> 9 ) * 0x537 ); }
			f = ( ( d << 10 ) | r ) ^ 0x5412;
			for ( q = 0; q <= 5; q++ ) { set( 8, q, bit( f, q ) ); }
			set( 8, 7, bit( f, 6 ) );
			set( 8, 8, bit( f, 7 ) );
			set( 7, 8, bit( f, 8 ) );
			for ( q = 9; q < 15; q++ ) { set( 14 - q, 8, bit( f, q ) ); }
			for ( q = 0; q < 8; q++ ) { set( size - 1 - q, 8, bit( f, q ) ); }
			for ( q = 8; q < 15; q++ ) { set( 8, size - 15 + q, bit( f, q ) ); }
			set( 8, size - 8, true );
		};
		format( 0 );
		if ( v >= 7 ) {
			var r = v;
			for ( i = 0; i < 12; i++ ) { r = ( r << 1 ) ^ ( ( r >>> 11 ) * 0x1F25 ); }
			var vb = ( v << 12 ) | r;
			for ( i = 0; i < 18; i++ ) {
				var a = size - 11 + i % 3, c = Math.floor( i / 3 );
				set( a, c, bit( vb, i ) );
				set( c, a, bit( vb, i ) );
			}
		}

		var n = 0;
		for ( var right = size - 1; right >= 1; right -= 2 ) {
			if ( right === 6 ) { right = 5; }
			for ( var vert = 0; vert < size; vert++ ) {
				for ( j = 0; j < 2; j++ ) {
					var x = right - j, y = ( ( right + 1 ) & 2 ) === 0 ? size - 1 - vert : vert;
					if ( ! fn[ y ][ x ] && n < all.length * 8 ) {
						mod[ y ][ x ] = bit( all[ n >>> 3 ], 7 - ( n & 7 ) );
						n++;
					}
				}
			}
		}

		/* Masks: keep the one with the lowest penalty. */
		var cond = [
			function ( x, y ) { return ( x + y ) % 2 === 0; },
			function ( x, y ) { return y % 2 === 0; },
			function ( x ) { return x % 3 === 0; },
			function ( x, y ) { return ( x + y ) % 3 === 0; },
			function ( x, y ) { return ( Math.floor( x / 3 ) + Math.floor( y / 2 ) ) % 2 === 0; },
			function ( x, y ) { return x * y % 2 + x * y % 3 === 0; },
			function ( x, y ) { return ( x * y % 2 + x * y % 3 ) % 2 === 0; },
			function ( x, y ) { return ( ( x + y ) % 2 + x * y % 3 ) % 2 === 0; }
		];
		var apply = function ( m ) {
			for ( var yy = 0; yy < size; yy++ ) {
				for ( var xx = 0; xx < size; xx++ ) {
					if ( ! fn[ yy ][ xx ] && cond[ m ]( xx, yy ) ) { mod[ yy ][ xx ] = ! mod[ yy ][ xx ]; }
				}
			}
		};
		var penalty = function () {
			var s = 0, dark = 0, yy, xx, run, prev;
			for ( var pass = 0; pass < 2; pass++ ) {
				for ( yy = 0; yy < size; yy++ ) {
					run = 0;
					prev = null;
					for ( xx = 0; xx < size; xx++ ) {
						var cur = pass ? mod[ xx ][ yy ] : mod[ yy ][ xx ];
						if ( cur === prev ) {
							run++;
							if ( run === 5 ) { s += 3; } else if ( run > 5 ) { s++; }
						} else { run = 1; prev = cur; }
					}
				}
			}
			for ( yy = 0; yy < size; yy++ ) {
				for ( xx = 0; xx < size; xx++ ) {
					if ( mod[ yy ][ xx ] ) { dark++; }
					if ( yy < size - 1 && xx < size - 1 && mod[ yy ][ xx ] === mod[ yy ][ xx + 1 ] && mod[ yy ][ xx ] === mod[ yy + 1 ][ xx ] && mod[ yy ][ xx ] === mod[ yy + 1 ][ xx + 1 ] ) { s += 3; }
				}
			}
			return s + Math.floor( Math.abs( dark * 20 - size * size * 10 ) / ( size * size ) ) * 10;
		};
		var best = 0, bestScore = Infinity;
		for ( var m = 0; m < 8; m++ ) {
			apply( m );
			format( m );
			var sc = penalty();
			if ( sc < bestScore ) { best = m; bestScore = sc; }
			apply( m );
		}
		apply( best );
		format( best );
		return { size: size, mod: mod };
	}

	/*
	 * Round style: dots for modules, ring-and-dot finder and alignment marks,
	 * and the code set in a circle filled with decorative dots (kept two modules
	 * away from the code, so its quiet zone stays clear).
	 */
	window.otvQR = function ( text ) {
		var q = encode( text );
		if ( ! q ) { return ''; }
		var n = q.size, mod = q.mod, x, y, out = '';
		var fr = Math.ceil( n * Math.SQRT1_2 + 2 );       /* radius of the dotted disc, in modules */
		var ring = fr + 1.2, half = ring + 1.5, off = half - n / 2;
		var f = function ( v ) { return Math.round( v * 100 ) / 100; };
		var dot = function ( cx, cy, r ) { return 'M' + f( cx - r ) + ' ' + f( cy ) + 'a' + r + ' ' + r + ' 0 1 0 ' + f( 2 * r ) + ' 0a' + r + ' ' + r + ' 0 1 0 ' + f( -2 * r ) + ' 0z'; };
		var skip = function ( x, y ) {
			/* The three finder marks are drawn as rings. */
			return ( x < 7 && y < 7 ) || ( x >= n - 7 && y < 7 ) || ( x < 7 && y >= n - 7 );
		};
		var al = [], rings = [];
		rings.push( [ 3.5, 3.5, 3, 1.5 ], [ n - 3.5, 3.5, 3, 1.5 ], [ 3.5, n - 3.5, 3, 1.5 ] );
		if ( n > 21 ) {
			var v = ( n - 17 ) / 4, na = Math.floor( v / 7 ) + 2, step = v === 32 ? 26 : Math.ceil( ( v * 4 + 4 ) / ( na * 2 - 2 ) ) * 2;
			al = [ 6 ];
			for ( var p = n - 7; al.length < na; p -= step ) { al.splice( 1, 0, p ); }
		}
		var isAl = {};
		al.forEach( function ( ay, i ) {
			al.forEach( function ( ax, j ) {
				var last = al.length - 1;
				if ( ( i === 0 && j === 0 ) || ( i === 0 && j === last ) || ( i === last && j === 0 ) ) { return; }
				rings.push( [ ax + 0.5, ay + 0.5, 2, 0.5 ] );
				for ( var dy = -2; dy <= 2; dy++ ) { for ( var dx = -2; dx <= 2; dx++ ) { isAl[ ( ax + dx ) + ',' + ( ay + dy ) ] = 1; } }
			} );
		} );
		for ( y = 0; y < n; y++ ) {
			for ( x = 0; x < n; x++ ) {
				if ( mod[ y ][ x ] && ! skip( x, y ) && ! isAl[ x + ',' + y ] ) { out += dot( x + 0.5 + off, y + 0.5 + off, 0.48 ); }
			}
		}
		var ringPaths = '';
		rings.forEach( function ( r ) {
			ringPaths += '<circle cx="' + f( r[ 0 ] + off ) + '" cy="' + f( r[ 1 ] + off ) + '" r="' + r[ 2 ] + '" fill="none" stroke="#000" stroke-width="1"/>';
			out += dot( r[ 0 ] + off, r[ 1 ] + off, r[ 3 ] );
		} );
		/* Decorative dots between the code and the outer ring (deterministic, from the text). */
		var seed = 0, k;
		for ( k = 0; k < text.length; k++ ) { seed = ( seed * 31 + text.charCodeAt( k ) ) | 0; }
		var rnd = function () { seed = ( seed * 1103515245 + 12345 ) & 0x7fffffff; return seed / 0x7fffffff; };
		var c = n / 2, lo = -Math.ceil( fr - c ), hi = n + Math.ceil( fr - c );
		for ( y = lo; y < hi; y++ ) {
			for ( x = lo; x < hi; x++ ) {
				var inCode = x >= -2 && x < n + 2 && y >= -2 && y < n + 2;
				var dx = x + 0.5 - c, dy = y + 0.5 - c;
				if ( ! inCode && Math.sqrt( dx * dx + dy * dy ) <= fr - 0.6 && rnd() < 0.45 ) { out += dot( x + 0.5 + off, y + 0.5 + off, 0.48 ); }
			}
		}
		var w = f( half * 2 );
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + w + ' ' + w + '">'
			+ '<circle cx="' + f( half ) + '" cy="' + f( half ) + '" r="' + f( half ) + '" fill="#fff"/>'
			+ '<circle cx="' + f( half ) + '" cy="' + f( half ) + '" r="' + f( ring ) + '" fill="none" stroke="#000" stroke-width="1"/>'
			+ ringPaths + '<path d="' + out + '" fill="#000"/></svg>';
	};
}() );
