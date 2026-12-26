<?php
/**
 * v1.8.0 — server-rendered content blocks: material rates table (O3.4),
 * grey-structure guide (O3.5, T7.6, L1.1–L1.4, G9), city data (C1.3–C1.5),
 * extra/Roman-Urdu FAQs (C2.3), hub lists (L4), methodology tables (G5),
 * cost index (G2) and small shortcodes used by the new pages.
 *
 * Every figure here comes from hcc_compute_estimate() — the same engine as
 * the calculator — so nothing on the page can contradict the tool.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function hcc_table( $head, $rows, $class = 'mini-table' ) {
	$h = '<div class="table-scroll"><table class="' . esc_attr( $class ) . '"><thead><tr>';
	foreach ( $head as $c ) $h .= '<th>' . $c . '</th>';
	$h .= '</tr></thead><tbody>';
	foreach ( $rows as $r ) {
		$h .= '<tr>';
		foreach ( $r as $c ) $h .= '<td>' . $c . '</td>';
		$h .= '</tr>';
	}
	return $h . '</tbody></table></div>';
}
/** Table cell amount; a no-break space keeps "PKR" with its number on phones. */
function hcc_pkr( $n ) { return str_replace( 'PKR ', 'PKR&nbsp;', esc_html( hcc_format_pkr( $n ) ) ); }

/* --------------------------------------------------------------------------
 * O3.4 / G4 — current material rates table with date + source per rate.
 * Sources come from the owner (Customizer). Until the owner enters them the
 * column honestly says these are ConstructionCostPK's planning defaults —
 * nothing is invented.
 * ------------------------------------------------------------------------ */
function hcc_material_rates_rows() {
	$r = hcc_default_calc_rates();
	return array(
		'cement' => array( 'Cement (50 kg bag)', 'PKR ' . number_format( $r['cement'] ) . ' per bag' ),
		'steel'  => array( 'Steel / saria (Grade 60)', 'PKR ' . number_format( $r['steel'] ) . ' per kg (PKR ' . number_format( $r['steel'] * 1000 ) . ' per ton)' ),
		'bricks' => array( 'Bricks (A-class)', 'PKR ' . number_format( $r['bricksPer1000'] ) . ' per 1,000' ),
		'sand'   => array( 'Sand', 'PKR ' . number_format( $r['sand'] ) . ' per cft' ),
		'crush'  => array( 'Crush / bajri', 'PKR ' . number_format( $r['crush'] ) . ' per cft' ),
	);
}
function hcc_material_rates_table() {
	$rows = array();
	// v1.18.0: the cement and steel rows link to their own rate pages.
	$guides = array( 'cement' => 'cement-rate-today-pakistan', 'steel' => 'steel-saria-rate-today' );
	foreach ( hcc_material_rates_rows() as $k => $row ) {
		$src = hcc_opt( 'source_' . $k );
		$src_html = $src ? wp_kses( $src, array( 'a' => array( 'href' => array(), 'rel' => array(), 'target' => array() ) ) ) : 'ConstructionCostPK planning rate — confirm with your local supplier';
		$label = esc_html( $row[0] );
		$guide = isset( $guides[ $k ] ) ? $guides[ $k ] : '';
		if ( $guide && hcc_page_exists( $guide ) && hcc_page_key() !== $guide ) $label = '<a href="' . esc_url( hcc_page_url( $guide ) ) . '">' . $label . '</a>';
		$rows[] = array( $label, '<strong>' . esc_html( $row[1] ) . '</strong>', esc_html( hcc_material_date_human( $k ) ), $src_html );
	}
	return hcc_table( array( 'Material', 'Rate used', 'Rate date', 'Source' ), $rows )
		. '<p class="hint">These are the default rates the calculator uses (editable in its "Advanced" panel). ' . hcc_cement_city_hint() . ' ' . esc_html( hcc_price_dates_text() ) . ' Market prices change weekly — always get a fresh quotation before buying. See <a href="' . esc_url( home_url( '/construction-material-rates/' ) ) . '">construction material rates</a> for notes on each material.</p>';
}
add_shortcode( 'hcc_material_rates', 'hcc_material_rates_table' );

/** v1.16.1: how much dearer per sq ft a complete double storey is than single storey (5 Marla, Lahore), in whole %. */
function hcc_storey_complete_premium() {
	$s = hcc_estimate( 1125, 1 ); $d = hcc_estimate( 1125, 2 );
	return max( 1, (int) round( ( $d['costPerSqft'] / $s['costPerSqft'] - 1 ) * 100 ) );
}
/** v1.16.1: the cement row is the national average; say that a chosen city uses its own price (e.g. Lahore 1,643). */
function hcc_cement_city_hint() {
	$nat = hcc_default_calc_rates()['cement'];
	$lah = hcc_city_cement_rate( 'lahore' );
	$m = hcc_city_default_rates( 'lahore' );
	$by_city = hcc_page_exists( 'construction-cost-by-city' ) ? ' (see <a href="' . esc_url( hcc_page_url( 'construction-cost-by-city' ) ) . '">cement price by city</a>)' : '';
	return 'The cement rate of PKR ' . esc_html( number_format( $nat ) ) . ' is the national average: when you pick a city, the calculator uses that city\'s own cement price instead, so Lahore figures on this site use PKR ' . esc_html( number_format( $lah ) ) . ' per bag' . $by_city . '. Bricks, sand and crush work the same way: in Lahore the calculator uses PKR ' . esc_html( number_format( $m['bricksPer1000'] ) ) . ' per 1,000 bricks, PKR ' . esc_html( number_format( $m['sand'] ) ) . ' per cft of sand and PKR ' . esc_html( number_format( $m['crush'] ) ) . ' per cft of crush (Pakistan Bureau of Statistics city prices, ' . esc_html( hcc_city_materials_month() ) . ').';
}

/* --------------------------------------------------------------------------
 * City tables.
 * ------------------------------------------------------------------------ */
function hcc_city_rate_rows( $city ) {
	$rows = array();
	$types = array(
		array( 'grey', 'standard', 'Grey structure (standard)' ),
		array( 'complete', 'economy', 'Complete house — economy' ),
		array( 'complete', 'standard', 'Complete house — standard' ),
		array( 'complete', 'premium', 'Complete house — premium' ),
		array( 'turnkey', 'standard', 'Turnkey — standard' ),
	);
	foreach ( $types as $t ) {
		$rows[] = array( esc_html( $t[2] ), hcc_pkr( hcc_rate_per_sqft( $t[0], $city, $t[1] ) ) . ' / sq ft' );
	}
	return $rows;
}
function hcc_sc_city_rates( $atts ) {
	$a = shortcode_atts( array( 'city' => 'lahore' ), $atts );
	$labels = hcc_city_labels();
	$label = isset( $labels[ $a['city'] ] ) ? $labels[ $a['city'] ] : 'Lahore';
	return hcc_table( array( 'Construction type (' . esc_html( $label ) . ')', 'Cost per sq ft (' . esc_html( hcc_year() ) . ')' ), hcc_city_rate_rows( $a['city'] ) )
		. '<p class="hint">1,000 sq ft single storey, typical design, calculator default material rates with ' . esc_html( $label ) . '\'s own cement, bricks, sand and crush prices (' . esc_html( hcc_rates_date_human() ) . ').</p>';
}
add_shortcode( 'hcc_city_rates', 'hcc_sc_city_rates' );

/** Common local plot sizes per city, in the units people actually use there. */
function hcc_city_plot_defs( $city ) {
	$defs = array(
		'lahore' => array(
			array( '3 Marla', 675, 1 ), array( '4 Marla', 900, 1 ), array( '5 Marla', 1125, 1 ), array( '7 Marla', 1575, 1 ),
			array( '8 Marla', 1800, 2 ), array( '10 Marla', 2250, 2 ), array( '1 Kanal', 4500, 2 ),
		),
		'karachi' => array(
			array( '120 sq yd (1,080 sq ft)', 1080, 2 ), array( '240 sq yd (2,160 sq ft)', 2160, 2 ), array( '400 sq yd (3,600 sq ft)', 3600, 2 ),
		),
		'islamabad' => array(
			array( '25×50 ft (1,250 sq ft)', 1250, 2 ), array( '30×60 ft (1,800 sq ft)', 1800, 2 ), array( '35×70 ft (2,450 sq ft)', 2450, 2 ), array( '50×90 ft (4,500 sq ft)', 4500, 2 ),
		),
	);
	$defs = array_merge( $defs, hcc_v116_city_plot_defs() );
	return isset( $defs[ $city ] ) ? $defs[ $city ] : $defs['lahore'];
}
function hcc_sc_city_plots( $atts ) {
	$a = shortcode_atts( array( 'city' => 'lahore' ), $atts );
	$rows = array();
	foreach ( hcc_city_plot_defs( $a['city'] ) as $d ) {
		$grey = hcc_estimate( $d[1], $d[2], 'grey', 'standard', $a['city'] );
		$comp = hcc_estimate( $d[1], $d[2], 'complete', 'standard', $a['city'] );
		$rows[] = array( esc_html( $d[0] ), 1 === $d[2] ? 'Single' : 'Double', number_format( $comp['covered'] ) . ' sq ft', hcc_pkr( $grey['grandTotal'] ), hcc_pkr( $comp['grandTotal'] ) );
	}
	return hcc_table( array( 'Plot', 'Storeys', 'Covered area', 'Grey structure', 'Complete (standard)' ), $rows );
}
add_shortcode( 'hcc_city_plots', 'hcc_sc_city_plots' );

/** All-city comparison table (city hub + cost index). */
function hcc_all_cities_rows() {
	$rows = array();
	$pages = array();
	foreach ( hcc_city_page_cities() as $c ) $pages[ $c ] = hcc_city_page_slug( $c );
	foreach ( hcc_city_labels() as $k => $label ) {
		$name = isset( $pages[ $k ] ) && hcc_page_exists( $pages[ $k ] ) ? '<a href="' . esc_url( hcc_page_url( $pages[ $k ] ) ) . '">' . esc_html( $label ) . '</a>' : esc_html( $label );
		$rows[ $k ] = array(
			'name' => $name,
			'grey' => hcc_rate_per_sqft( 'grey', $k ),
			'complete' => hcc_rate_per_sqft( 'complete', $k ),
			'5m' => hcc_estimate( 1125, 1, 'complete', 'standard', $k )['grandTotal'],
		);
	}
	return $rows;
}
function hcc_sc_city_table() {
	$rows = array();
	foreach ( hcc_all_cities_rows() as $r ) {
		$rows[] = array( $r['name'], hcc_pkr( $r['grey'] ), hcc_pkr( $r['complete'] ), hcc_pkr( $r['5m'] ) );
	}
	return hcc_table( array( 'City', 'Grey structure / sq ft', 'Complete house / sq ft', '5 Marla complete (' . number_format( hcc_suggest_covered_area( 1125, 1 ) ) . ' sq ft)' ), $rows )
		. '<p class="hint">Standard quality, typical design. Rates last updated ' . esc_html( hcc_rates_date_human() ) . '. City differences come from local labour rates and each city\'s own cement, bricks, sand and crush prices; see the <a href="' . esc_url( home_url( '/methodology/' ) ) . '">methodology</a>.</p>';
}
add_shortcode( 'hcc_city_table', 'hcc_sc_city_table' );

/* --------------------------------------------------------------------------
 * Plot-size tables for the new 3 / 4 Marla pages.
 * ------------------------------------------------------------------------ */
function hcc_sc_plot_tables( $atts ) {
	$a = shortcode_atts( array( 'marla' => 3, 'sqyd' => 0, 'storeys' => 1, 'part' => 'cost', 'city' => 'lahore', 'options' => '1,2' ), $atts );
	$plot = $a['sqyd'] ? (float) $a['sqyd'] * 9 : (float) $a['marla'] * 225;
	$st = max( 1, (int) $a['storeys'] );
	$city = isset( hcc_city_labels()[ $a['city'] ] ) ? $a['city'] : 'lahore';
	if ( 'qty' === $a['part'] ) {
		return hcc_qty_table( hcc_estimate( $plot, $st, 'grey', 'standard', $city ) );
	}
	if ( 'storeys' === $a['part'] ) {
		$rows = array();
		$names = array( 1 => 'Single storey', 2 => 'Double storey', 3 => 'Three storeys' );
		if ( 'karachi' === $city ) $names = array( 1 => 'Ground floor only', 2 => 'Ground + 1', 3 => 'Ground + 2' );
		foreach ( array_map( 'intval', explode( ',', $a['options'] ) ) as $s ) {
			if ( ! isset( $names[ $s ] ) ) continue;
			$c = hcc_estimate( $plot, $s, 'complete', 'standard', $city ); $g = hcc_estimate( $plot, $s, 'grey', 'standard', $city );
			$rows[] = array( $names[ $s ], number_format( $c['covered'] ) . ' sq ft', hcc_pkr( $g['grandTotal'] ), hcc_pkr( $c['grandTotal'] ) );
		}
		$note = '';
		if ( count( $rows ) > 1 ) {
			// v1.13.2: readers expect a second floor to be cheaper per sq ft; say why it is not.
			$more = hcc_page_exists( 'double-storey-house-construction-cost' ) ? ' <a href="' . esc_url( hcc_page_url( 'double-storey-house-construction-cost' ) ) . '">Double storey cost guide</a>.' : '';
			$note = '<p class="hint">Each extra storey makes the grey structure about 3% dearer per sq ft: bigger columns and footings, more steel, a staircase, scaffolding and carrying material up. Finishing costs the same on every floor, so a complete house comes out only about ' . hcc_storey_complete_premium() . '% dearer per sq ft. What you save is land and plot cost, not construction per sq ft.' . $more . '</p>';
		}
		return hcc_table( array( 'Option', 'Covered area', 'Grey structure', 'Complete (standard)' ), $rows ) . $note;
	}
	$rows = array();
	$g = hcc_estimate( $plot, $st, 'grey', 'standard', $city );
	$rows[] = array( 'Grey structure only', hcc_pkr( $g['costPerSqft'] ), hcc_pkr( $g['grandTotal'] ) );
	foreach ( array( 'economy', 'standard', 'premium' ) as $q ) {
		$c = hcc_estimate( $plot, $st, 'complete', $q, $city );
		$rows[] = array( 'Complete house — ' . $q . ' quality', hcc_pkr( $c['costPerSqft'] ), hcc_pkr( $c['grandTotal'] ) );
	}
	return hcc_table( array( 'Construction type', 'Cost / sq ft', 'Estimated total' ), $rows );
}
add_shortcode( 'hcc_plot_tables', 'hcc_sc_plot_tables' );

/* --------------------------------------------------------------------------
 * v1.10 — size answers: plot size under each Marla standard, a conversion
 * table and a small Marla / Kanal / sq ft / gaz converter.
 * ------------------------------------------------------------------------ */
function hcc_marla_standards() {
	return array( 225 => 'Society Marla (225 sq ft)', 250 => 'Karachi / Cantonment (250 sq ft)', 272 => 'Land Revenue (272 sq ft)', '272.25' => 'Patwari / revenue record (272.25 sq ft)' );
}
function hcc_num( $n, $dec = 0 ) {
	return hcc_trim_number( number_format( $n, $dec ) );
}
/** [hcc_size_box marla="7"] — how big an N Marla plot is, under every standard. */
function hcc_sc_size_box( $atts ) {
	$a = shortcode_atts( array( 'marla' => 5 ), $atts );
	$m = max( 0.5, (float) $a['marla'] );
	$label = 0 == fmod( $m, 20 ) ? hcc_num( $m / 20 ) . ' Kanal (' . hcc_num( $m ) . ' Marla)' : hcc_num( $m, 1 ) . ' Marla';
	$dims = array( '3' => '22.5 × 30 ft or 20 × 34 ft', '4' => '25 × 36 ft', '5' => '25 × 45 ft', '6' => '30 × 45 ft', '7' => '35 × 45 ft', '8' => '30 × 60 ft', '10' => 'about 35 × 65 ft', '20' => '50 × 90 ft', '40' => '75 × 120 ft or 90 × 100 ft' );
	$k = hcc_num( $m, 1 );
	$sq = $m * 225;
	$rows = array();
	foreach ( hcc_marla_standards() as $per => $name ) {
		$f = $m * (float) $per;
		$rows[] = array( esc_html( $name ), hcc_num( $f, 2 ) . ' sq ft', hcc_num( $f / 9, 1 ) . ' sq yd (gaz)', hcc_num( $f * 0.09290304, 1 ) . ' m²' );
	}
	return '<p class="size-answer"><strong>' . esc_html( $label ) . ' = ' . number_format( $sq ) . ' sq ft</strong> (' . hcc_num( $sq / 9, 1 ) . ' sq yd or gaz, about ' . hcc_num( $sq * 0.09290304 ) . ' m², ' . hcc_num( $m / 20, 2 ) . ' Kanal) under the common 225 sq ft Marla.'
		. ( isset( $dims[ $k ] ) ? ' Common plot dimensions: ' . esc_html( $dims[ $k ] ) . '.' : '' ) . ' Under the older 272.25 sq ft Marla the same plot is ' . hcc_num( $m * 272.25, 2 ) . ' sq ft.</p>'
		. hcc_table( array( 'Marla standard', esc_html( $label ), 'Square yards', 'Square metres' ), $rows )
		. hcc_sc_area_converter( array( 'value' => $m ) )
		. '<p class="hint">Need every size in one table? See our <a href="' . esc_url( home_url( '/marla-kanal-standards-pakistan/' ) ) . '">Marla, Kanal &amp; sq ft conversion guide</a>.</p>';
}
add_shortcode( 'hcc_size_box', 'hcc_sc_size_box' );

/** [hcc_marla_conversions] — the conversions people search for most. */
function hcc_sc_marla_conversions() {
	$rows = array();
	foreach ( array( 1, 2, 3, 4, 5, 6, 7, 8, 10, 12, 15 ) as $m ) {
		$rows[] = array( $m . ' Marla', number_format( $m * 225 ) . ' sq ft', hcc_num( $m * 25 ) . ' gaz', hcc_num( $m * 272.25, 2 ) . ' sq ft', hcc_num( $m / 20, 2 ) . ' Kanal' );
	}
	foreach ( array( 1, 2, 4, 8 ) as $k ) {
		$rows[] = array( $k . ' Kanal', number_format( $k * 4500 ) . ' sq ft', number_format( $k * 500 ) . ' gaz', number_format( $k * 5445 ) . ' sq ft', ( $k * 20 ) . ' Marla' );
	}
	return hcc_table( array( 'Size', 'Sq ft (225 Marla)', 'Sq yd / gaz (225 Marla)', 'Sq ft (272.25 Marla)', 'In Marla / Kanal' ), $rows )
		. '<p class="hint">1 Kanal is always 20 Marla. 1 acre = 43,560 sq ft = 8 Kanal = 160 Marla under the 272.25 sq ft revenue Marla.</p>';
}
add_shortcode( 'hcc_marla_conversions', 'hcc_sc_marla_conversions' );

/** [hcc_area_converter] — converts between Marla, Kanal, sq ft, sq yd, m² and acres in the browser. */
function hcc_sc_area_converter( $atts = array() ) {
	$a = shortcode_atts( array( 'value' => 7 ), $atts );
	$start = max( 0, (float) $a['value'] );
	$opts = '';
	foreach ( hcc_marla_standards() as $per => $name ) $opts .= '<option value="' . esc_attr( $per ) . '">' . esc_html( $name ) . '</option>';
	$h = '<div class="area-converter card" id="area-converter"><h3>Marla, Kanal &amp; square feet converter</h3><div class="row-inline">'
		. '<label>Amount <input type="number" id="ac-val" value="' . esc_attr( hcc_num( $start, 2 ) ) . '" min="0" step="any" inputmode="decimal"></label>'
		. '<label>Unit <select id="ac-unit"><option value="marla">Marla</option><option value="kanal">Kanal</option><option value="sqft">Sq ft</option><option value="sqyd">Sq yd (gaz)</option><option value="sqm">Square metres</option><option value="acre">Acre</option></select></label>'
		. '<label>Marla standard <select id="ac-std">' . $opts . '</select></label></div>'
		. '<output id="ac-out" for="ac-val ac-unit ac-std" aria-live="polite"></output></div>';
	$h .= '<script data-no-optimize="1">(function(){var v=document.getElementById("ac-val"),u=document.getElementById("ac-unit"),s=document.getElementById("ac-std"),o=document.getElementById("ac-out");if(!v)return;'
		. 'function f(n,d){return (+n.toFixed(d)).toLocaleString("en-US",{maximumFractionDigits:d});}'
		. 'function run(){var x=parseFloat(v.value)||0,m=parseFloat(s.value),sq={marla:m,kanal:20*m,sqft:1,sqyd:9,sqm:10.7639104,acre:43560}[u.value]*x;'
		. 'o.innerHTML="<strong>"+f(sq,2)+" sq ft</strong> = "+f(sq/9,2)+" sq yd (gaz) = "+f(sq/10.7639104,2)+" m² = <strong>"+f(sq/m,2)+" Marla</strong> = "+f(sq/m/20,3)+" Kanal = "+f(sq/43560,4)+" acre";}'
		. 'v.addEventListener("input",run);u.addEventListener("change",run);s.addEventListener("change",run);run();})();</script>';
	return $h;
}
add_shortcode( 'hcc_area_converter', 'hcc_sc_area_converter' );

/** [hcc_sqyd_table] — Karachi plot sizes in square yards, single storey and ground + 1. */
function hcc_sc_sqyd_table( $atts ) {
	$a = shortcode_atts( array( 'city' => 'karachi' ), $atts );
	$rows = array();
	foreach ( array( 80, 120, 200, 240, 400, 500, 1000 ) as $yd ) {
		$p = $yd * 9;
		$one = hcc_estimate( $p, 1, 'complete', 'standard', $a['city'] );
		$two = hcc_estimate( $p, 2, 'complete', 'standard', $a['city'] );
		$g2 = hcc_estimate( $p, 2, 'grey', 'standard', $a['city'] );
		$rows[] = array( $yd . ' sq yd', number_format( $p ) . ' sq ft', hcc_pkr( $one['grandTotal'] ), number_format( $two['covered'] ) . ' sq ft', hcc_pkr( $g2['grandTotal'] ), hcc_pkr( $two['grandTotal'] ) );
	}
	return hcc_table( array( 'Plot', 'Plot area', 'Ground floor only (complete)', 'Ground + 1 covered', 'Ground + 1 grey structure', 'Ground + 1 complete' ), $rows )
		. '<p class="hint">Standard quality, typical design, calculator default rates (' . esc_html( hcc_rates_date_human() ) . '). 1 sq yd = 9 sq ft.</p>';
}
add_shortcode( 'hcc_sqyd_table', 'hcc_sc_sqyd_table' );

/**
 * v1.20.0 — ground coverage Bahria Town Karachi allows per plot size, as
 * reported by published guides to its by-laws (linked on the Karachi page):
 * 70% on 125 sq yd, 65% on 250 sq yd and 50% from 500 sq yd up.
 */
function hcc_bahria_karachi_coverage() {
	return array( 125 => 0.70, 250 => 0.65, 500 => 0.50, 1000 => 0.50 );
}
/** [hcc_bahria_karachi_table] — ground + 1 house cost at the full covered area Bahria Town Karachi allows, Karachi rates. */
function hcc_sc_bahria_karachi_table() {
	$rows = array();
	foreach ( hcc_bahria_karachi_coverage() as $yd => $cov ) {
		$plot = $yd * 9;
		$area = (int) round( $plot * $cov * 2 );
		$grey = hcc_estimate( $plot, 2, 'grey', 'standard', 'karachi', $area );
		$comp = hcc_estimate( $plot, 2, 'complete', 'standard', 'karachi', $area );
		$rows[] = array( number_format( $yd ) . ' sq yd', round( $cov * 100 ) . '%', number_format( $area ) . ' sq ft', hcc_pkr( $grey['grandTotal'] ), hcc_pkr( $comp['grandTotal'] ) );
	}
	return hcc_table( array( 'Plot', 'Coverage per floor', 'Ground + 1 covered', 'Grey structure', 'Complete (standard)' ), $rows )
		. '<p class="hint">Standard quality, typical design, Karachi rates (' . esc_html( hcc_rates_date_human() ) . '), built to the full coverage on both floors. Bahria Town\'s own design, utility and completion charges, the boundary wall and a basement are not included.</p>';
}
add_shortcode( 'hcc_bahria_karachi_table', 'hcc_sc_bahria_karachi_table' );

/** [hcc_steel_rate_table] — the planning steel rate per kg, per 40 kg (maund) and per ton, with its date. */
function hcc_sc_steel_rate_table() {
	$r = hcc_default_calc_rates()['steel'];
	return hcc_table( array( 'Grade 60 saria', 'Planning rate', 'Checked on' ), array(
		array( 'Per kg', 'PKR ' . number_format( $r ), esc_html( hcc_material_date_human( 'steel' ) ) ),
		array( 'Per 40 kg (1 man / maund)', 'PKR ' . number_format( $r * 40 ), esc_html( hcc_material_date_human( 'steel' ) ) ),
		array( 'Per 50 kg', 'PKR ' . number_format( $r * 50 ), esc_html( hcc_material_date_human( 'steel' ) ) ),
		array( 'Per ton (1,000 kg)', 'PKR ' . number_format( $r * 1000 ), esc_html( hcc_material_date_human( 'steel' ) ) ),
	) );
}
add_shortcode( 'hcc_steel_rate_table', 'hcc_sc_steel_rate_table' );

/** Saria sizes by sut (1 sut = 1/8 inch): mm diameter and kg per foot (D² / 533). */
function hcc_steel_sut_sizes() {
	return array( 3 => 10, 4 => 12, 5 => 16, 6 => 20, 8 => 25 );
}
function hcc_steel_sut_kg_ft( $mm ) {
	return $mm * $mm / 533;
}
/** [hcc_steel_sut_table] — sut-wise saria rate: per foot, per 40 ft bar and per ton, from the planning rate. */
function hcc_sc_steel_sut_table() {
	$r = hcc_default_calc_rates()['steel'];
	$rows = array();
	foreach ( hcc_steel_sut_sizes() as $sut => $mm ) {
		$kg = hcc_steel_sut_kg_ft( $mm );
		$rows[] = array( $sut . ' sut (' . $mm . ' mm)', hcc_num( $kg, 2 ) . ' kg', 'PKR ' . number_format( round( $kg * $r ) ), hcc_num( $kg * 40, 1 ) . ' kg', 'PKR ' . number_format( round( $kg * 40 * $r, -1 ) ), number_format( round( 1000 / ( $kg * 40 ) ) ) );
	}
	return hcc_table( array( 'Saria size', 'Weight per ft', 'Rate per ft', 'One 40 ft bar', 'Price per 40 ft bar', 'Bars in 1 ton' ), $rows )
		. '<p class="hint">Worked out from the Grade 60 planning rate of PKR ' . number_format( $r ) . ' per kg (' . esc_html( hcc_material_date_human( 'steel' ) ) . ') and the standard weight D² / 533 kg per ft. Dealers sell by weight, so the per-bar price moves with the per-kg rate; thin 3 sut bars are sometimes a little dearer per kg. Bars are also sold in 30 ft and 60 ft lengths.</p>';
}
add_shortcode( 'hcc_steel_sut_table', 'hcc_sc_steel_sut_table' );

/* --------------------------------------------------------------------------
 * Material-page tables (cement / steel) — quantities per plot size and the
 * budget impact of a price move. Uses the engine's quantity factors.
 * ------------------------------------------------------------------------ */
/** Material quantity table for one estimate — quantities come from the engine. */
/** Material name linked to its rate page (internal links to the cement / saria guides). */
function hcc_material_link( $slug, $label ) {
	return hcc_page_exists( $slug ) ? '<a href="' . esc_url( hcc_page_url( $slug ) ) . '">' . esc_html( $label ) . '</a>' : esc_html( $label );
}
function hcc_qty_table( $e ) {
	$qt = $e['qty'];
	$rows = array(
		array( hcc_material_link( 'cement-rate-today-pakistan', 'Cement' ), number_format( round( $qt['cementBags'] ) ) . ' bags' ),
		array( hcc_material_link( 'steel-saria-rate-today', 'Steel (saria)' ), number_format( round( $qt['steelKg'] ) ) . ' kg' ),
		array( 'Bricks', number_format( round( $qt['bricks'] ) ) ),
		array( 'Sand', number_format( round( $qt['sandCft'] ) ) . ' cft' ),
		array( 'Crush (aggregate)', number_format( round( $qt['crushCft'] ) ) . ' cft' ),
	);
	return hcc_table( array( 'Material', 'Approx. quantity (' . number_format( $e['covered'] ) . ' sq ft)' ), $rows );
}

function hcc_std_plots() {
	return array( array( '3 Marla', 675, 1 ), array( '5 Marla', 1125, 1 ), array( '7 Marla', 1575, 1 ), array( '10 Marla', 2250, 2 ), array( '1 Kanal', 4500, 2 ) );
}
function hcc_sc_material_need( $atts ) {
	$a = shortcode_atts( array( 'material' => 'cement' ), $atts );
	$b = hcc_base_qty_per_sqft();
	$r = hcc_default_calc_rates();
	$rows = array();
	foreach ( hcc_std_plots() as $p ) {
		$e = hcc_estimate( $p[1], $p[2], 'grey' );
		$cv = $e['covered'];
		if ( 'steel' === $a['material'] ) {
			$kg = round( $e['qty']['steelKg'] );
			$rows[] = array( esc_html( $p[0] ) . ( 2 === $p[2] ? ' (double storey)' : '' ), number_format( $cv ) . ' sq ft', number_format( $kg ) . ' kg (' . number_format( $kg / 1000, 1 ) . ' ton)', hcc_pkr( $kg * $r['steel'] ), hcc_pkr( $kg * 10 ) );
		} else {
			$bags = round( $e['qty']['cementBags'] );
			$rows[] = array( esc_html( $p[0] ) . ( 2 === $p[2] ? ' (double storey)' : '' ), number_format( $cv ) . ' sq ft', number_format( $bags ) . ' bags', hcc_pkr( $bags * $r['cement'] ), hcc_pkr( $bags * 100 ) );
		}
	}
	$head = 'steel' === $a['material']
		? array( 'House', 'Covered area', 'Steel needed', 'Cost at planning rate', 'Budget change per PKR 10/kg move' )
		: array( 'House', 'Covered area', 'Cement needed', 'Cost at planning rate', 'Budget change per PKR 100/bag move' );
	return hcc_table( $head, $rows ) . '<p class="hint">Standard quality, typical design; excludes the city factor and delivery. Quantities: ' . ( 'steel' === $a['material'] ? $b['steelKg'] . ' kg' : $b['cementBags'] . ' bags' ) . ' per sq ft of covered area, plus 3% per storey above the ground floor — see the <a href="' . esc_url( home_url( '/methodology/' ) ) . '">methodology</a>.</p>';
}
add_shortcode( 'hcc_material_need', 'hcc_sc_material_need' );

/** Owner-entered market price list (brand|price|source|date per line). */
function hcc_sc_market_prices( $atts ) {
	$a = shortcode_atts( array( 'material' => 'cement' ), $atts );
	$raw = hcc_opt( 'market_' . $a['material'] );
	if ( ! $raw ) {
		return '<div class="notice-box">We only publish brand-wise market prices once they are checked against a named dealer or published price list. Until then, use the planning rate above and ask two or three local dealers for today\'s quote.</div>';
	}
	$rows = array();
	foreach ( preg_split( '/\r?\n/', $raw ) as $line ) {
		$p = array_map( 'trim', explode( '|', $line ) );
		if ( count( $p ) < 2 || '' === $p[0] ) continue;
		$rows[] = array( esc_html( $p[0] ), esc_html( $p[1] ), isset( $p[2] ) ? esc_html( $p[2] ) : '', isset( $p[3] ) ? esc_html( $p[3] ) : '' );
	}
	$note = 'steel' === $a['material']
		? '<p class="hint">These are prices published online by the source named in each row. They are not quotes, and we have not confirmed them with the mills. Our planning rate of PKR ' . number_format( hcc_default_calc_rates()['steel'] ) . ' per kg also allows for delivery, wastage and binding wire. Ask your dealer for the price on the day you buy.</p>'
		: '';
	return hcc_table( array( 'cement' === $a['material'] ? 'City / brand' : 'Brand / grade', 'Price', 'Source', 'Date' ), $rows ) . $note;
}
add_shortcode( 'hcc_market_prices', 'hcc_sc_market_prices' );

/* --------------------------------------------------------------------------
 * L4 — hub lists. Every hub lists all of its published spokes.
 * ------------------------------------------------------------------------ */
/** v1.13.0: next to any lanter cost figure, point to the sister roof slab calculator. */
function hcc_slab_site_note( $key ) {
	if ( 'lanter-roof-slab-cost-pakistan' !== $key || ! defined( 'HCC_SLAB_SITE' ) ) return '';
	return ' <span class="hub-sum">· Detailed slab estimates: <a href="' . esc_url( HCC_SLAB_SITE ) . '" rel="noopener" target="_blank">SlabCostCalculator.com</a></span>';
}

function hcc_sc_hub_list( $atts ) {
	$a = shortcode_atts( array( 'cluster' => 'plot' ), $atts );
	$figs = hcc_headline_figures();
	$h = '<ul class="hub-list">';
	foreach ( hcc_page_registry() as $key => $d ) {
		if ( $d['cluster'] !== $a['cluster'] || 'hub' === $d['type'] || ! hcc_page_exists( $key ) ) continue;
		$h .= '<li><a href="' . esc_url( hcc_page_url( $key ) ) . '"><strong>' . esc_html( $d['label'] ) . '</strong></a>'
			. ( isset( $figs[ $key ] ) ? ' <span class="hub-fig">' . esc_html( $figs[ $key ] ) . '</span>' : '' )
			. '<br><span class="hub-sum">' . esc_html( $d['card'] ) . '</span>' . hcc_slab_site_note( $key ) . '</li>';
	}
	return $h . '</ul>';
}
add_shortcode( 'hcc_hub_list', 'hcc_sc_hub_list' );

/** O3.8 — headline figure per guide, computed live from the engine. */
function hcc_headline_figures() {
	$f = array();
	foreach ( hcc_plot_sizes_sqft() as $k => $p ) {
		$f[ $k . '-house-construction-cost' ] = '≈ PKR ' . hcc_lakh_crore( hcc_estimate( $p[0], $p[1] )['grandTotal'] ) . ' complete';
	}
	$f['grey-structure-cost-calculator'] = '≈ ' . hcc_format_pkr( hcc_rate_per_sqft( 'grey' ) ) . ' / sq ft';
	$f['marla-kanal-standards-pakistan'] = '1 Marla = 225–272.25 sq ft';
	$f['double-storey-house-construction-cost'] = '≈ ' . hcc_format_pkr( hcc_estimate( 1125, 2 )['costPerSqft'] ) . ' / sq ft complete';
	$f['120-sq-yard-house-construction-cost-karachi'] = '≈ PKR ' . hcc_lakh_crore( hcc_estimate( 1080, 2, 'complete', 'standard', 'karachi' )['grandTotal'] ) . ' ground + 1';
	$f['lanter-roof-slab-cost-pakistan'] = '≈ ' . hcc_format_pkr( hcc_lanter_qty( 1000 )['per_sqft'] ) . ' / sq ft material';
	foreach ( hcc_city_page_cities() as $c ) {
		$f[ 'construction-cost-' . $c ] = '≈ ' . hcc_format_pkr( hcc_rate_per_sqft( 'complete', $c ) ) . ' / sq ft';
	}
	$r = hcc_default_calc_rates();
	$f['cement-rate-today-pakistan'] = 'PKR ' . number_format( $r['cement'] ) . ' / bag (planning rate)';
	$f['steel-saria-rate-today'] = 'PKR ' . number_format( $r['steel'] ) . ' / kg (planning rate)';
	return $f;
}

/* --------------------------------------------------------------------------
 * O3.5 / T7.6 / L1.1–L1.4 / G9 — grey structure guide.
 * ------------------------------------------------------------------------ */
/** Inline bar chart of grey structure cost per sq ft by city, from the engine (v1.9.0; replaces a static image with frozen prices). */
function hcc_grey_city_chart_svg() {
	$rates = array();
	foreach ( hcc_city_labels() as $k => $label ) $rates[ $label ] = hcc_rate_per_sqft( 'grey', $k );
	arsort( $rates );
	$max = max( $rates );
	$rowh = 30; $top = 10; $h = $top + count( $rates ) * $rowh + 26;
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 ' . $h . '" width="600" height="' . $h . '" role="img" aria-labelledby="greyCityTitle"><title id="greyCityTitle">Grey structure cost per square foot in ' . count( $rates ) . ' Pakistani cities, ' . esc_html( hcc_rates_date_human() ) . ' default rates</title><g font-family="sans-serif" font-size="13">';
	$y = $top;
	foreach ( $rates as $label => $r ) {
		$w = round( 330 * $r / $max );
		$svg .= '<text x="0" y="' . ( $y + 15 ) . '" fill="#122c4a" font-weight="700">' . esc_html( $label ) . '</text>';
		$svg .= '<rect x="110" y="' . $y . '" width="330" height="20" rx="4" fill="#eef2f8"/><rect x="110" y="' . $y . '" width="' . $w . '" height="20" rx="4" fill="#d79a2b"/>';
		$svg .= '<text x="600" y="' . ( $y + 15 ) . '" text-anchor="end" fill="#122c4a" font-weight="700">PKR ' . esc_html( number_format( round( $r ) ) ) . '</text>';
		$y += $rowh;
	}
	return $svg . '</g><text x="0" y="' . ( $h - 6 ) . '" font-family="sans-serif" font-size="11" fill="#8a94a3">Standard quality, 1,000 sq ft single storey, structure materials + labour, no finishing</text></svg>';
}

function hcc_variant_before_calculator( $variant ) {
	if ( 'grey-structure' === $variant ) {
		$rows = array();
		foreach ( hcc_all_cities_rows() as $r ) $rows[] = array( $r['name'], hcc_pkr( $r['grey'] ) . ' / sq ft' );
		ob_start(); ?>
		<section class="static-page pre-calc"><div class="card">
			<h2>Grey Structure Rates by City (<?php echo esc_html( hcc_year() ); ?>)</h2>
			<?php echo hcc_table( array( 'City', 'Grey structure cost (standard)' ), $rows ); ?>
			<figure class="illo">
				<?php echo hcc_grey_city_chart_svg(); // phpcs:ignore -- built from escaped engine numbers ?>
				<figcaption>Grey structure cost per sq ft by city — standard quality, 1,000 sq ft single storey.</figcaption>
			</figure>
		</div></section>
		<?php return ob_get_clean();
	}
	return '';
}

function hcc_variant_after_calculator( $variant ) {
	if ( 'grey-structure' !== $variant ) return '';
	$q = hcc_quality_table();
	$g = hcc_rate_per_sqft( 'grey' );
	$labour_share = $q['standard']['greyLabour'] / $g;
	$e5 = hcc_estimate( 1125, 1, 'grey' ); $e5d = hcc_estimate( 1125, 2, 'grey' );
	$e10 = hcc_estimate( 2250, 2, 'grey' ); $e10s = hcc_estimate( 2250, 1, 'grey' );
	$u = function ( $k ) { return esc_url( home_url( '/' . $k . '/' ) ); };
	$labour_rows = array();
	foreach ( array( 'economy' => 'Economy', 'standard' => 'Standard', 'premium' => 'Premium' ) as $k => $l ) {
		$labour_rows[] = array( $l, 'PKR ' . number_format( $q[ $k ]['greyLabour'] ) . ' / sq ft', hcc_pkr( hcc_rate_per_sqft( 'grey', 'lahore', $k ) ) . ' / sq ft' );
	}
	ob_start(); ?>
	<section class="static-page guide-extra"><div class="card">
		<h2>Grey Structure in Pakistan: The Complete Guide</h2>
		<p>Grey structure (also called the "structure" or "dhancha" stage) is the part of a house that holds it up and closes it in: excavation, foundation, damp-proof course (DPC), columns, beams, roof slabs, brick walls and the staircase. Everything that makes the house liveable — plaster, flooring, paint, doors, windows, plumbing and electrical fittings — belongs to the finishing stage. At current calculator rates, grey structure costs about <strong><?php echo hcc_pkr( $g ); ?> per sq ft</strong> in Lahore at standard quality, about <?php echo esc_html( hcc_cost_shares()['grey_of_complete'] ); ?>% of a complete house.</p>

		<h3>What is included in grey structure?</h3>
		<ul>
			<li>Excavation, plain cement concrete (PCC) under footings and the RCC or brick foundation</li>
			<li>Damp-proof course and back-filling with compaction</li>
			<li>RCC columns, beams, lintels and roof slabs, including shuttering and steel fixing</li>
			<li>Brick masonry for external and internal walls, and the staircase structure</li>
			<li>Conduit and pipe sleeves that must be placed before concrete is poured</li>
		</ul>
		<h3>What is usually excluded?</h3>
		<ul>
			<li>Plaster (many contractors quote it separately), flooring, tiles and paint</li>
			<li>Doors, windows, grills, kitchen and bathroom fittings</li>
			<li>Electrical wiring and fittings, water tanks, gas connection</li>
			<li>Boundary wall, gate and map approval fees — add these in the calculator above</li>
		</ul>
		<p>Always ask your contractor to write the scope in the agreement. Two "grey structure" quotes can differ by 15% simply because one includes plaster and water-proofing and the other does not.</p>

		<h3>Labour only vs with material: contractor rates</h3>
		<p>Contractors in Pakistan quote grey structure in two ways. A <strong>labour-only</strong> ("theka labour") rate covers masons, steel fixers and helpers while you buy every bag of cement and every bar of steel yourself. A <strong>with-material</strong> rate covers labour and materials together. The calculator's assumptions for Lahore are:</p>
		<?php echo hcc_table( array( 'Quality', 'Labour only (structure)', 'With material (grey total)' ), $labour_rows ); ?>
		<p>At standard quality, labour is about <?php echo esc_html( round( $labour_share * 100 ) ); ?>% of the grey structure cost and materials the remaining <?php echo esc_html( 100 - round( $labour_share * 100 ) ); ?>%. A labour-only contract gives you control over material quality and price, but you carry the risk of wastage and must be on site to receive deliveries. A with-material contract is simpler but hides the material margin, so ask for an itemized bill of quantities.</p>

		<h3>Worked examples: 5 Marla and 10 Marla</h3>
		<?php echo hcc_table( array( 'House', 'Covered area', 'Grey structure cost (Lahore, standard)' ), array(
			array( '<a href="' . $u( '5-marla-house-construction-cost' ) . '">5 Marla, single storey</a>', number_format( $e5['covered'] ) . ' sq ft', hcc_pkr( $e5['grandTotal'] ) ),
			array( '5 Marla, double storey', number_format( $e5d['covered'] ) . ' sq ft', hcc_pkr( $e5d['grandTotal'] ) ),
			array( '10 Marla, single storey', number_format( $e10s['covered'] ) . ' sq ft', hcc_pkr( $e10s['grandTotal'] ) ),
			array( '<a href="' . $u( '10-marla-house-construction-cost' ) . '">10 Marla, double storey</a>', number_format( $e10['covered'] ) . ' sq ft', hcc_pkr( $e10['grandTotal'] ) ),
		) ); ?>
		<p>So the <a href="<?php echo $u( '5-marla-house-construction-cost' ); ?>">grey structure cost of a 5 Marla house</a> is about PKR <?php echo esc_html( hcc_lakh_crore( $e5['grandTotal'] ) ); ?> for a single storey, while a <a href="<?php echo $u( '10-marla-house-construction-cost' ); ?>">10 Marla double storey grey structure</a> comes to about PKR <?php echo esc_html( hcc_lakh_crore( $e10['grandTotal'] ) ); ?>. For a large plot, the <a href="<?php echo $u( '1-kanal-house-construction-cost' ); ?>">1 Kanal grey structure budget</a> is about PKR <?php echo esc_html( hcc_lakh_crore( hcc_estimate( 4500, 2, 'grey' )['grandTotal'] ) ); ?> for a double storey. Double storey buildings cost a little more per sq ft because columns, steel and scaffolding increase with height.</p>

		<h3>Pre-calculated grey structure examples</h3>
		<?php
		$ex = array();
		foreach ( hcc_std_plots() as $p ) {
			$e = hcc_estimate( $p[1], $p[2], 'grey' );
			$ex[] = array( esc_html( $p[0] ), 1 === $p[2] ? 'Single' : 'Double', number_format( $e['covered'] ) . ' sq ft', hcc_pkr( $e['costPerSqft'] ), hcc_pkr( $e['grandTotal'] ), hcc_pkr( round( $e['grandTotal'] / ( $p[1] / 225 ), -3 ) ) );
		}
		echo hcc_table( array( 'Plot', 'Storeys', 'Covered area', 'Grey / sq ft', 'Grey structure total', 'Per Marla of plot' ), $ex );
		?>

		<h3>Common grey structure mistakes that cost money</h3>
		<ol>
			<li><strong>Starting without a structural drawing.</strong> Column sizes and steel are then decided on site, which usually means either over-use of steel or an unsafe structure.</li>
			<li><strong>Not curing concrete.</strong> Slabs and columns need to be kept wet for at least 7 days (longer in winter); skipping it weakens concrete you have already paid for.</li>
			<li><strong>Buying all cement at once.</strong> Cement loses strength in storage, especially in humid weather — buy in batches that match the work schedule.</li>
			<li><strong>Ignoring conduit and plumbing sleeves.</strong> Breaking a finished slab to pass a pipe costs more than planning the sleeve before the pour.</li>
			<li><strong>Comparing quotes with different scope.</strong> Check whether plaster, water-proofing, DPC and shuttering are included before choosing the cheapest rate.</li>
		</ol>
		<p>For finishing costs, material prices and every other plot size, see <a href="<?php echo $u( 'construction-cost-guides' ); ?>">all construction cost guides</a> or check today's <a href="<?php echo $u( 'construction-material-rates' ); ?>">material rates</a>.</p>

		<h3>Material rates used on this page</h3>
		<?php echo hcc_material_rates_table(); ?>
	</div></section>
	<?php
	return ob_get_clean();
}

function hcc_grey_structure_extra_faq_items() {
	$q = hcc_quality_table();
	return array(
		array(
			'q' => 'What is the labour rate for grey structure in Pakistan?',
			'a' => 'The calculator assumes a structure labour rate of about PKR ' . number_format( $q['economy']['greyLabour'] ) . ' per sq ft at economy quality, PKR ' . number_format( $q['standard']['greyLabour'] ) . ' at standard quality and PKR ' . number_format( $q['premium']['greyLabour'] ) . ' at premium quality in Lahore, adjusted by a city factor. Labour-only contractors quote this rate while the owner buys the materials.',
		),
	);
}

/* --------------------------------------------------------------------------
 * City FAQs (computed) + C2.3 Roman Urdu FAQs.
 * ------------------------------------------------------------------------ */
function hcc_city_faq_items( $city ) {
	$labels = hcc_city_labels();
	$L = isset( $labels[ $city ] ) ? $labels[ $city ] : 'Lahore';
	$comp = hcc_rate_per_sqft( 'complete', $city );
	$grey = hcc_rate_per_sqft( 'grey', $city );
	$items = array(
		array(
			'q' => 'What is the construction cost per sq ft in ' . $L . ' in ' . hcc_year() . '?',
			'a' => 'At standard quality, the calculator estimates about ' . hcc_format_pkr( $comp ) . ' per sq ft for a complete house and ' . hcc_format_pkr( $grey ) . ' per sq ft for grey structure in ' . $L . ' (rates last updated ' . hcc_rates_date_human() . '). Economy finishing is cheaper and premium finishing costs more — see the table on this page.',
		),
	);
	$authority = array(
		'lahore' => 'Inside LDA-controlled areas, building plans are approved by the Lahore Development Authority under its building and zoning regulations. Private schemes such as DHA Lahore and Bahria Town approve plans through their own building control departments, each with its own fee schedule and coverage rules.',
		'karachi' => 'Most of Karachi falls under the Sindh Building Control Authority (SBCA), which approves building plans under the Karachi Building & Town Planning Regulations. Cantonment areas — including DHA Karachi, which falls under Clifton Cantonment Board — and some housing schemes follow their own approval process.',
		'islamabad' => 'In CDA sectors, building plans are approved by the Capital Development Authority\'s building control section. Private housing societies in the capital territory, such as DHA and Bahria Town, approve plans through their own offices under rules that must follow the CDA framework.',
	);
	foreach ( hcc_v116_city_facts() as $k => $f ) $authority[ $k ] = $f['faq_authority'];
	if ( isset( $authority[ $city ] ) ) {
		$items[] = array( 'q' => 'Who approves house maps in ' . $L . '?', 'a' => $authority[ $city ] . ' Fees change — always get the current schedule from the relevant authority before budgeting.' );
	}
	$cf = hcc_city_factors();
	$f = isset( $cf[ $city ] ) ? $cf[ $city ] : 1;
	$ql = hcc_quality_table();
	$items[] = array(
		'q' => 'What is the grey structure labour rate per sq ft in ' . $L . '?',
		'a' => 'A labour-only (theka labour) contract for grey structure in ' . $L . ' costs about PKR ' . number_format( round( $ql['standard']['greyLabour'] * $f ) ) . ' per sq ft at standard quality (economy about PKR ' . number_format( round( $ql['economy']['greyLabour'] * $f ) ) . ', premium about PKR ' . number_format( round( $ql['premium']['greyLabour'] * $f ) ) . '). You buy the cement, steel, bricks, sand and crush yourself. With material, grey structure comes to about ' . hcc_format_pkr( $grey ) . ' per sq ft.',
	);
	$plots = hcc_city_plot_defs( $city );
	$first = $plots[0];
	// Lahore's table starts at 3 Marla; the FAQ stays on 5 Marla, the size people ask about.
	foreach ( $plots as $p ) {
		if ( 'lahore' === $city && '5 Marla' === $p[0] ) $first = $p;
	}
	$e = hcc_estimate( $first[1], $first[2], 'complete', 'standard', $city );
	$items[] = array(
		'q' => 'How much does a ' . preg_replace( '/\s*\(.*\)$/', '', $first[0] ) . ' house cost to build in ' . $L . '?',
		'a' => 'Built ' . ( 1 === $first[2] ? 'single storey' : 'double storey' ) . ' with about ' . number_format( $e['covered'] ) . ' sq ft of covered area, a standard-quality complete house costs roughly ' . hcc_format_pkr( $e['grandTotal'] ) . ' in ' . $L . ', or about ' . hcc_format_pkr( hcc_estimate( $first[1], $first[2], 'grey', 'standard', $city )['grandTotal'] ) . ' for grey structure only.',
	);
	return $items;
}

function hcc_roman_urdu_faq_items( $variant ) {
	$sizes = array_map( function ( $s ) { return array( strtolower( $s[0] ), $s[1], $s[2] ); }, hcc_plot_sizes() );
	if ( isset( $sizes[ $variant ] ) ) {
		$s = $sizes[ $variant ];
		$c = hcc_estimate( $s[1], $s[2] ); $g = hcc_estimate( $s[1], $s[2], 'grey' );
		return array(
			array( 'q' => ucfirst( $s[0] ) . ' ghar banane mein kitna kharcha aata hai?', 'a' => 'Lahore ke standard rates par ' . $s[0] . ' ka ' . ( 1 === $s[2] ? 'single storey' : 'double storey' ) . ' mukammal ghar taqreeban PKR ' . hcc_lakh_crore( $c['grandTotal'] ) . ' mein banta hai, aur sirf grey structure taqreeban PKR ' . hcc_lakh_crore( $g['grandTotal'] ) . ' mein. Apne sheher aur quality ke hisaab se upar wala calculator istemal karein.' ),
			array( 'q' => ucfirst( $s[0] ) . ' ' . ( 1 === $s[2] ? 'double' : 'single' ) . ' storey ghar banane ka kharcha kitna hai?', 'a' => ( 1 === $s[2] ? 'Double storey' : 'Single storey' ) . ' ' . $s[0] . ' ghar standard quality par taqreeban PKR ' . hcc_lakh_crore( hcc_estimate( $s[1], 1 === $s[2] ? 2 : 1 )['grandTotal'] ) . ' mein mukammal hota hai (grey structure taqreeban PKR ' . hcc_lakh_crore( hcc_estimate( $s[1], 1 === $s[2] ? 2 : 1, 'grey' )['grandTotal'] ) . '). Calculator mein "Storeys" badal kar apna hisaab dekhein.' ),
			array( 'q' => ucfirst( $s[0] ) . ' ghar ke liye kitna cement aur saria chahiye?', 'a' => 'Taqreeban ' . number_format( round( $g['qty']['cementBags'] ) ) . ' bori cement, ' . number_format( round( $g['qty']['steelKg'] ) ) . ' kg saria aur ' . number_format( round( $g['qty']['bricks'] ) ) . ' eentein (standard quality, ' . number_format( $c['covered'] ) . ' sq ft covered area). Design aur quality ke saath yeh miqdaar badal sakti hai.' ),
			array( 'q' => ucfirst( $s[0] ) . ' ghar ka lanter kitne ka padta hai?', 'a' => 'Single storey ' . $s[0] . ' ghar ka lanter taqreeban ' . number_format( hcc_plot_lanter_figures( $s[1] / 225 )['area'] ) . ' sq ft ka hota hai. 5 inch (1:2:4) lanter ka sirf material taqreeban PKR ' . hcc_lakh_crore( hcc_plot_lanter_figures( $s[1] / 225 )['q']['material'] ) . ' ka banta hai, labour aur shuttering alag. Apni chhat ka hisaab <a href="' . esc_url( home_url( '/lanter-roof-slab-cost-pakistan/' ) ) . '">lanter calculator</a> ya <a href="' . esc_url( HCC_SLAB_SITE ) . '">SlabCostCalculator.com</a> par lagayein.' ),
		);
	}
	if ( 0 === strpos( $variant, 'city-' ) ) {
		$city = substr( $variant, 5 );
		$labels = hcc_city_labels();
		$L = isset( $labels[ $city ] ) ? $labels[ $city ] : 'Lahore';
		return array(
			array( 'q' => $L . ' mein ghar banane ka per square foot rate kya hai?', 'a' => $L . ' mein standard quality ka mukammal ghar taqreeban ' . hcc_format_pkr( hcc_rate_per_sqft( 'complete', $city ) ) . ' per sq ft aur grey structure taqreeban ' . hcc_format_pkr( hcc_rate_per_sqft( 'grey', $city ) ) . ' per sq ft mein banta hai (' . hcc_year() . ').' ),
			array( 'q' => $L . ' mein naqsha (map) kahan se pass hota hai?', 'a' => 'Yeh aap ki society ya area par munhasir hai — sarkari authority ya society ka apna building control department. Fees aur rules pehle confirm kar lein.' ),
		);
	}
	if ( 'marla-standards' === $variant ) {
		return array(
			array( 'q' => '1 marla kitne square feet ka hota hai?', 'a' => 'Zyada tar societies (LDA, DHA, Bahria Town) mein 1 marla 225 sq ft ka hota hai, lekin Karachi/cantonment mein 250 sq ft aur purane revenue record (patwari) mein 272.25 sq ft bhi istemal hota hai.' ),
			array( 'q' => '1 kanal mein kitne marla hote hain?', 'a' => '1 kanal hamesha 20 marla ka hota hai — lekin marla ke standard ke hisaab se 1 kanal 4,500 se 5,445 sq ft tak ho sakta hai.' ),
			array( 'q' => '7 marla mein kitne square feet aur kitne gaz hote hain?', 'a' => '225 sq ft wale marla se 7 marla = 1,575 sq ft = 175 gaz (sq yd). Purane 272.25 sq ft wale marla se 7 marla = 1,905.75 sq ft. Kisi bhi size ke liye upar wala converter istemal karein.' ),
			array( 'q' => '1 marla kitne gaz ka hota hai?', 'a' => '225 sq ft wala 1 marla 25 gaz (sq yd) ka hota hai, aur 272.25 sq ft wala 1 marla 30.25 gaz ka.' ),
		);
	}
	if ( 'grey-structure' === $variant ) {
		return array(
			array( 'q' => 'Grey structure ka rate per square foot kya hai?', 'a' => 'Lahore mein standard quality ka grey structure taqreeban ' . hcc_format_pkr( hcc_rate_per_sqft( 'grey' ) ) . ' per sq ft mein banta hai (material + labour). Sirf labour ka rate taqreeban PKR ' . number_format( hcc_quality_table()['standard']['greyLabour'] ) . ' per sq ft hai.' ),
			array( 'q' => 'Grey structure mein kya kya shamil hota hai?', 'a' => 'Foundation, DPC, columns, beams, lintel, chhat (slab), eenton ki deewarein aur seerhi. Plaster, tiles, rang, darwaze, khirkiyan, bijli aur plumbing fittings finishing mein aati hain.' ),
		);
	}
	return array();
}

/* --------------------------------------------------------------------------
 * G5 — methodology tables straight from the engine.
 * ------------------------------------------------------------------------ */
function hcc_sc_methodology() {
	$b = hcc_base_qty_per_sqft();
	$q = hcc_quality_table();
	$cf = hcc_city_factors();
	$labels = hcc_city_labels();
	$out = '<h2>Material quantities per sq ft of covered area</h2>';
	$out .= hcc_table( array( 'Material', 'Standard quality, per sq ft' ), array(
		array( 'Cement', $b['cementBags'] . ' bags (50 kg)' ), array( 'Steel (saria)', $b['steelKg'] . ' kg' ),
		array( 'Bricks', $b['bricks'] . ' nos.' ), array( 'Sand', $b['sandCft'] . ' cft' ), array( 'Crush', $b['crushCft'] . ' cft' ),
	) );
	$out .= '<h2>Quality factors and labour/finishing rates</h2>';
	$rows = array();
	foreach ( $q as $k => $v ) {
		$rows[] = array( ucfirst( $k ), $v['qtyFactor'], 'PKR ' . number_format( $v['greyLabour'] ), 'PKR ' . number_format( $v['finishRate'] ), round( $v['finishLabourShare'] * 100 ) . '%', 'PKR ' . number_format( $v['turnkeyRate'] ) );
	}
	$out .= hcc_table( array( 'Quality', 'Quantity factor', 'Structure labour / sq ft', 'Finishing / sq ft', 'Labour share of finishing', 'Turnkey add-on / sq ft' ), $rows );
	// v1.18.2: the remaining assumptions, read from the engine's own tables.
	$out .= '<h2>Extra rooms and boundary wall rates</h2>';
	$rows = array();
	foreach ( hcc_room_unit_cost() as $k => $v ) {
		$rows[] = array( ucfirst( $k ), hcc_pkr( $v['bathroom'] ), hcc_pkr( $v['kitchen'] / 2 ), hcc_pkr( $v['kitchen'] ), hcc_pkr( $q[ $k ]['wallRatePerRft'] ) );
	}
	$out .= hcc_table( array( 'Quality', 'Each extra bathroom', 'Each extra kitchen (complete house)', 'Each extra kitchen (turnkey)', 'Boundary wall / running ft' ), $rows );
	$out .= '<p class="hint">One bathroom per two bedrooms (rounded up) and one kitchen are already included. The default 3 bedrooms and 3 bathrooms therefore add one extra bathroom. For the city adjustment, a boundary wall counts as 62% material and 38% labour.</p>';
	$out .= '<h2>Design factors</h2>';
	$names = array( 'efficient' => 'Efficient / simple layout', 'typical' => 'Typical layout', 'complex' => 'Architecturally complex' );
	$rows = array();
	foreach ( hcc_design_complexity_table() as $k => $v ) $rows[] = array( $names[ $k ], number_format( $v['qtyBump'], 2 ), number_format( $v['labourFactor'], 2 ) );
	$out .= hcc_table( array( 'Design', 'Material quantity factor', 'Labour factor' ), $rows );
	$out .= '<p class="hint">The labour factor applies to structure labour, finishing labour and the turnkey add-on. In the material and labour totals, a basement is split 65% material and 35% labour.</p>';
	$out .= '<h2>City factors</h2>';
	$rows = array();
	foreach ( $labels as $k => $l ) $rows[] = array( esc_html( $l ), number_format( $cf[ $k ], 2 ) );
	$out .= hcc_table( array( 'City', 'Labour & finishing factor (Lahore = 1.00)' ), $rows );
	$out .= '<h2>Material prices by city</h2>' . hcc_sc_city_labour_table();
	$out .= '<h2>Default material rates</h2>' . hcc_material_rates_table();
	return $out;
}
add_shortcode( 'hcc_methodology_tables', 'hcc_sc_methodology' );

/* --------------------------------------------------------------------------
 * G2 — Pakistan Construction Cost Index. A snapshot is stored for each
 * month of rates so month-on-month change is real history, not a guess.
 * ------------------------------------------------------------------------ */
/**
 * v1.9.0: an edition is stored per month and tagged with the method version.
 * If the engine's formulas change (HCC_ENGINE_VERSION), old months stay as
 * history but the new method starts its own baseline, so a methodology change
 * (such as the bricks fix) is never reported as month-on-month inflation.
 * Within a month the edition is refreshed when the default rates change.
 * v1.19.1: the edition month is the month of the rates (hcc_index_month()).
 */
function hcc_cost_index_snapshot() {
	$month = hcc_index_month();
	$hist = get_option( 'hcc_cost_index_history', array() );
	if ( ! is_array( $hist ) ) $hist = array();
	// A rates date set back by mistake must not rewrite an earlier edition.
	if ( $hist && $month < max( array_keys( $hist ) ) ) return $hist;
	$city_cement = array_map( function ( $c ) { return (float) $c['rate']; }, hcc_city_cement_rates() );
	$snap = array(
		'rates_date' => hcc_rates_date(), 'rates' => hcc_default_calc_rates(), 'method' => HCC_ENGINE_VERSION, 'city_cement' => $city_cement, 'city_materials' => hcc_city_material_rates(),
		'cement_date' => hcc_material_date( 'cement' ), 'steel_date' => hcc_material_date( 'steel' ), 'materials_month' => hcc_city_materials_month(),
	);
	$cur = isset( $hist[ $month ] ) ? $hist[ $month ] : array();
	if ( array_diff_key( $cur, array( 'cities' => 1 ) ) != $snap ) {
		$snap['cities'] = array();
		foreach ( array_keys( hcc_city_labels() ) as $c ) {
			$snap['cities'][ $c ] = array( 'grey' => round( hcc_rate_per_sqft( 'grey', $c ) ), 'complete' => round( hcc_rate_per_sqft( 'complete', $c ) ) );
		}
		$hist[ $month ] = $snap;
		ksort( $hist );
		update_option( 'hcc_cost_index_history', $hist, false );
	}
	return $hist;
}
/** What each calculation method did, for the index history. Add a line whenever HCC_ENGINE_VERSION goes up. */
function hcc_index_methods() {
	return array(
		1 => 'launch formula',
		2 => 'corrected brick quantity and storey factor',
		3 => 'each city\'s own cement price',
		4 => 'each city\'s own cement, bricks, sand and crush prices',
	);
}
/**
 * v1.19.1 — the December 2026 change from method 3 to 4, worked out on the
 * same rates (12 December 2026): city => grey before, complete before, grey
 * after, complete after. The whole difference is method, not market price.
 */
function hcc_index_method_change_html() {
	$d = array(
		'lahore' => array( 3074, 4634, 3295, 4855 ), 'karachi' => array( 2991, 4532, 3010, 4551 ), 'islamabad' => array( 3108, 4743, 3365, 4999 ),
		'rawalpindi' => array( 2935, 4448, 3204, 4717 ), 'faisalabad' => array( 2907, 4374, 2978, 4445 ), 'multan' => array( 2907, 4355, 2877, 4325 ),
		'peshawar' => array( 2855, 4294, 2971, 4410 ), 'gujranwala' => array( 2936, 4394, 3194, 4652 ), 'sialkot' => array( 2928, 4395, 3077, 4543 ),
		'hyderabad' => array( 2907, 4355, 2685, 4133 ), 'sargodha' => array( 2894, 4333, 2837, 4276 ),
	);
	$rows = array();
	foreach ( hcc_city_labels() as $k => $l ) {
		if ( ! isset( $d[ $k ] ) ) continue;
		$p = ( $d[ $k ][3] / $d[ $k ][1] - 1 ) * 100;
		$rows[] = array( esc_html( $l ), hcc_pkr( $d[ $k ][1] ), hcc_pkr( $d[ $k ][3] ), ( $p > 0 ? '+' : '' ) . number_format( $p, 1 ) . '%' );
	}
	return '<h2>December 2026 method change (not a price change)</h2>'
		. '<p>In December 2026 the calculator began to use each city\'s own bricks, sand and crush prices from the Pakistan Bureau of Statistics. Before that, every city used one national rate. The table shows the same house on the same day, 12 December 2026, with both methods. The difference comes only from the method: it does not mean that construction became dearer or cheaper.</p>'
		. hcc_table( array( 'City', 'Earlier method, complete / sq ft', 'New method, complete / sq ft', 'Effect of the method' ), $rows );
}
function hcc_sc_cost_index() {
	$hist = hcc_cost_index_snapshot();
	$months = array_keys( $hist );
	$cur_m = end( $months );
	$cur = $hist[ $cur_m ];
	$method = function ( $m ) use ( $hist ) { return isset( $hist[ $m ]['method'] ) ? (int) $hist[ $m ]['method'] : 1; };
	$cur_meth = $method( $cur_m );
	// Only compare with an earlier edition made with the same method.
	$same = array_values( array_filter( $months, function ( $m ) use ( $method, $cur_meth ) { return $method( $m ) === $cur_meth; } ) );
	$prev_m = count( $same ) > 1 ? $same[ count( $same ) - 2 ] : null;
	$prev = $prev_m ? $hist[ $prev_m ] : null;
	$chg = function ( $now, $before ) {
		if ( ! $before ) return 'Baseline';
		$p = ( $now - $before ) / $before * 100;
		return ( $p > 0 ? '+' : '' ) . number_format( $p, 1 ) . '%';
	};
	$rows = array();
	foreach ( hcc_city_labels() as $k => $l ) {
		if ( ! isset( $cur['cities'][ $k ] ) ) continue;
		$c = $cur['cities'][ $k ];
		$p = ( $prev && isset( $prev['cities'][ $k ] ) ) ? $prev['cities'][ $k ] : null;
		$rows[] = array( esc_html( $l ), hcc_pkr( $c['grey'] ), esc_html( $chg( $c['grey'], $p ? $p['grey'] : 0 ) ), hcc_pkr( $c['complete'] ), esc_html( $chg( $c['complete'], $p ? $p['complete'] : 0 ) ) );
	}
	$human = function ( $m ) { return date_i18n( 'F Y', strtotime( $m . '-01 12:00:00' ) ); };
	$change = $prev_m ? 'Change since ' . $human( $prev_m ) : 'Monthly change';
	$out = '<h2>City-wise construction cost — ' . esc_html( $human( $cur_m ) ) . '</h2>';
	$out .= hcc_table( array( 'City', 'Grey / sq ft', $change, 'Complete / sq ft', $change ), $rows );
	$out .= '<p class="hint">' . ( $prev_m
		? 'Both editions use the same calculation method, so the change shown comes from the rates, not from the method.'
		: 'This edition is a new baseline: ' . ( count( $months ) > 1 ? 'the calculation method changed, so it is not compared with earlier months.' : 'it is the first one.' ) . ' The monthly change starts with the next edition.' ) . '</p>';
	$day = function ( $d ) { return date_i18n( 'j F Y', strtotime( $d . ' 12:00:00' ) ); };
	$row = function ( $label, $path, $date ) use ( $cur, $prev, $chg ) {
		$get = function ( $s ) use ( $path ) {
			foreach ( $path as $p ) { if ( ! is_array( $s ) || ! isset( $s[ $p ] ) ) return 0; $s = $s[ $p ]; }
			return (float) $s;
		};
		return array( $label, 'PKR ' . number_format( $get( $cur ) ), esc_html( $date ), esc_html( $chg( $get( $cur ), $get( $prev ) ) ) );
	};
	$cement_date = $day( isset( $cur['cement_date'] ) ? $cur['cement_date'] : $cur['rates_date'] );
	$steel_date = $day( isset( $cur['steel_date'] ) ? $cur['steel_date'] : $cur['rates_date'] );
	$survey = isset( $cur['materials_month'] ) ? $cur['materials_month'] : hcc_city_materials_month();
	$out .= '<h2>Material rates in this edition</h2>' . hcc_table( array( 'Material', 'Rate', 'Price date', $change ), array(
		$row( 'Cement, national average (50 kg bag)', array( 'rates', 'cement' ), $cement_date ),
		$row( 'Cement, Lahore (50 kg bag)', array( 'city_cement', 'lahore' ), $cement_date ),
		$row( 'Steel (per kg)', array( 'rates', 'steel' ), $steel_date ),
		$row( 'Bricks, Lahore (per 1,000)', array( 'city_materials', 'lahore', 'bricksPer1000' ), $survey ),
		$row( 'Sand, Lahore (per cft)', array( 'city_materials', 'lahore', 'sand' ), $survey ),
		$row( 'Crush, Lahore (per cft)', array( 'city_materials', 'lahore', 'crush' ), $survey ),
	) );
	$out .= '<p class="hint">Every city has its own cement, bricks, sand and crush price; Lahore is shown as the example. Edition: ' . esc_html( $human( $cur_m ) ) . ', rates reviewed ' . esc_html( $day( $cur['rates_date'] ) ) . '.</p>';
	if ( count( $months ) > 1 ) {
		$names = hcc_index_methods();
		$out .= '<h2>Index history (complete house, per sq ft)</h2><p>Compare only months that have the same method number. A jump between two methods is not a market price change.</p>';
		$hrows = array();
		$used = array();
		foreach ( array_reverse( $months ) as $m ) {
			$n = $method( $m );
			$used[ $n ] = '<li><strong>Method ' . $n . ':</strong> ' . esc_html( isset( $names[ $n ] ) ? $names[ $n ] : 'updated formula' ) . '</li>';
			$hrows[] = array( esc_html( $human( $m ) ), (string) $n, hcc_pkr( $hist[ $m ]['cities']['lahore']['complete'] ), hcc_pkr( $hist[ $m ]['cities']['karachi']['complete'] ), hcc_pkr( $hist[ $m ]['cities']['islamabad']['complete'] ) );
		}
		$out .= hcc_table( array( 'Month', 'Method', 'Lahore', 'Karachi', 'Islamabad' ), $hrows ) . '<ul>' . implode( '', $used ) . '</ul>';
	}
	return $out . hcc_index_method_change_html();
}
add_shortcode( 'hcc_cost_index', 'hcc_sc_cost_index' );

/* --------------------------------------------------------------------------
 * X1 — embed code box.
 * ------------------------------------------------------------------------ */
function hcc_sc_embed_code() {
	$src = home_url( '/?hcc_embed=calculator' );
	$code = '<iframe src="' . esc_url( $src ) . '" width="100%" height="1500" style="border:0;max-width:960px" loading="lazy" title="House Construction Cost Calculator Pakistan"></iframe>' . "\n" . '<p style="font-size:13px">Powered by <a href="' . esc_url( home_url( '/' ) ) . '">ConstructionCostPK — House Construction Cost Calculator</a></p>';
	return '<label for="hcc-embed-code"><strong>Copy this code into your page (HTML view):</strong></label><textarea id="hcc-embed-code" class="embed-code" rows="5" readonly onclick="this.select()">' . esc_textarea( $code ) . '</textarea>'
		. '<p><a class="btn btn-secondary" href="' . esc_url( $src ) . '" target="_blank" rel="noopener">Preview the widget</a></p>';
}
add_shortcode( 'hcc_embed_code', 'hcc_sc_embed_code' );
