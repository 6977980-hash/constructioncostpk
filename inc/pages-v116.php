<?php
/**
 * v1.16.0 — city-wise rates.
 *
 * Six more city guides (Rawalpindi, Faisalabad, Multan, Peshawar,
 * Gujranwala, Sargodha). Search Console already shows "construction cost
 * <city>" and "<city> mein ghar" queries for them. Like the v1.8 city pages,
 * every figure comes from the calculator engine and today's rates: the
 * city's own cement price (PBS weekly city prices, see
 * hcc_city_cement_rates()) and its labour factor. Each page carries its own
 * approving bodies, plot sizes and local building notes, so they are not
 * copies of one another.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** Cities that have their own guide page, in menu order. */
function hcc_city_page_cities() {
	return array( 'lahore', 'karachi', 'islamabad', 'rawalpindi', 'faisalabad', 'multan', 'peshawar', 'gujranwala', 'sargodha' );
}
function hcc_city_page_slug( $city ) {
	return 'construction-cost-' . $city;
}

/** Local facts for the v1.16 city pages. All prose; numbers are added from the engine. */
function hcc_v116_city_facts() {
	return array(
		'rawalpindi' => array(
			'card' => 'RDA, cantonment, DHA & Bahria — Pindi per sq ft rates',
			'plots' => 'Rawalpindi plots are sold in Marla and Kanal. DHA, Bahria Town and most newer schemes use the 225 sq ft Marla; older mohallas and revenue land often use the larger 272.25 sq ft Marla, so check your plot papers first.',
			'authority' => 'Areas controlled by the <strong>Rawalpindi Development Authority (RDA)</strong> get building plans approved by RDA. Large parts of the city fall under the <strong>Rawalpindi and Chaklala Cantonment Boards</strong>, which run their own approvals. <strong>DHA Islamabad–Rawalpindi</strong> and <strong>Bahria Town</strong> approve maps through their own offices, and the rest of the city comes under the municipal corporation.',
			'faq_authority' => 'RDA approves building plans in its controlled areas; the Rawalpindi and Chaklala Cantonment Boards approve plans inside cantonment limits; DHA and Bahria Town approve maps through their own offices.',
			'notes' => array(
				'<strong>Higher seismic hazard:</strong> Rawalpindi shares Islamabad\'s seismic zone, so structural engineers specify more steel and stronger column–beam joints than in Lahore. Follow the approved structural drawing; never cut steel to save money.',
				'<strong>Uneven and sloping plots:</strong> many plots along the Murree Road, Adiala Road and newer schemes need extra excavation, retaining walls or a deeper foundation. The per sq ft rate does not include these, so add them separately.',
				'<strong>Water supply:</strong> line water is irregular in many areas, so most owners budget for a bore and an underground tank.',
				'<strong>Cheaper than Islamabad:</strong> labour in Rawalpindi costs less than in the CDA sectors, which is why the same house costs less per sq ft here.',
			),
			'compare' => array( 'islamabad', 'lahore' ),
			'refs' => array( 'rda', 'pbs', 'pec' ),
		),
		'faisalabad' => array(
			'card' => 'FDA approvals, 5 to 10 Marla & 1 Kanal costs',
			'plots' => 'Faisalabad plots are sold in Marla and Kanal. Approved housing schemes mostly use the 225 sq ft Marla, while older city areas and land on revenue record are often measured with the 272.25 sq ft Marla.',
			'authority' => 'Inside its controlled area, the <strong>Faisalabad Development Authority (FDA)</strong> approves building plans and private housing schemes. Other parts of the city come under the <strong>Municipal Corporation Faisalabad</strong>, and cantonment areas follow the cantonment board.',
			'faq_authority' => 'The Faisalabad Development Authority (FDA) approves building plans inside its controlled area; other parts of the city come under the Municipal Corporation, and approved private schemes follow their own building rules.',
			'notes' => array(
				'<strong>Brackish groundwater in many areas:</strong> do not mix or cure concrete with salty bore water, and spend a little more on a proper damp-proof course (DPC) at plinth level. Rising damp is the most common defect in Faisalabad houses.',
				'<strong>Flat land:</strong> most plots are level, so excavation and foundation costs are usually close to the standard rate.',
				'<strong>Hot summers:</strong> roof insulation or heat-proofing on the top slab cuts cooling bills; budget for it as an extra.',
				'<strong>Lower labour than Lahore:</strong> masons and steel fixers charge less than in Lahore, which keeps the per sq ft cost lower.',
			),
			'compare' => array( 'lahore', 'multan' ),
			'refs' => array( 'pbs', 'pec' ),
		),
		'multan' => array(
			'card' => 'MDA, DHA Multan & cantonment — per sq ft rates',
			'plots' => 'Multan plots are sold in Marla and Kanal. DHA Multan and most new schemes use the 225 sq ft Marla; older areas and revenue land often use 272.25 sq ft per Marla.',
			'authority' => 'The <strong>Multan Development Authority (MDA)</strong> approves building plans in its controlled area. <strong>DHA Multan</strong> approves maps through its own office, the <strong>Multan Cantonment Board</strong> handles cantonment areas, and the rest of the city comes under the municipal corporation.',
			'faq_authority' => 'The Multan Development Authority (MDA) approves building plans in its controlled area; DHA Multan and the Multan Cantonment Board run their own approvals.',
			'notes' => array(
				'<strong>Extreme summer heat:</strong> Multan regularly passes 45°C, so roof insulation, a light-coloured roof finish and good cross-ventilation pay for themselves in electricity bills.',
				'<strong>Curing in the heat:</strong> concrete and plaster dry out fast in summer. Keep slabs wet for at least 7 to 10 days and avoid pouring the lanter in the hottest hours.',
				'<strong>Lower labour rates:</strong> labour costs less than in Lahore, so the same house costs less per sq ft here.',
				'<strong>Dust and wind:</strong> plan a boundary wall and good door and window seals; they matter more here than in northern cities.',
			),
			'compare' => array( 'lahore', 'faisalabad' ),
			'refs' => array( 'pbs', 'pec' ),
		),
		'peshawar' => array(
			'card' => 'PDA, Hayatabad & DHA Peshawar — per sq ft rates',
			'plots' => 'Peshawar plots are sold in Marla and Kanal. Check which Marla your plot uses: newer schemes generally use 225 sq ft, while much of the older city and revenue land uses the larger 272.25 sq ft Marla, which makes the same "5 Marla" about 20% bigger.',
			'authority' => 'The <strong>Peshawar Development Authority (PDA)</strong> approves building plans in its schemes, such as Hayatabad and Regi Model Town. <strong>Peshawar Cantonment Board</strong> handles cantonment areas, <strong>DHA Peshawar</strong> approves maps through its own office, and other areas come under the local municipal administration.',
			'faq_authority' => 'The Peshawar Development Authority (PDA) approves plans in its schemes such as Hayatabad and Regi Model Town; the Cantonment Board and DHA Peshawar run their own approvals, and other areas come under the local municipal administration.',
			'notes' => array(
				'<strong>Cement plants nearby:</strong> several cement plants in Khyber Pakhtunkhwa supply Peshawar, which is one reason the city\'s cement price is below the national average in PBS data.',
				'<strong>Higher seismic hazard:</strong> Peshawar sits in a more active seismic zone than Lahore. Use the steel shown on the structural drawing, and do not skip ties in columns and beams.',
				'<strong>Cold winters:</strong> concrete and plaster cure slowly in December and January, so allow more time between stages and protect fresh work from frost at night.',
				'<strong>Lowest labour of the big cities:</strong> labour rates in Peshawar are among the lowest in our city list, so the total per sq ft cost is lower too.',
			),
			'compare' => array( 'islamabad', 'rawalpindi' ),
			'refs' => array( 'pbs', 'pec' ),
		),
		'gujranwala' => array(
			'card' => 'GDA & DHA Gujranwala — per sq ft rates',
			'plots' => 'Gujranwala plots are sold in Marla and Kanal. DHA Gujranwala and most approved schemes use the 225 sq ft Marla; older areas and revenue land often use 272.25 sq ft per Marla.',
			'authority' => 'The <strong>Gujranwala Development Authority (GDA)</strong> approves building plans and private housing schemes in its controlled area. <strong>DHA Gujranwala</strong> approves maps through its own office, cantonment areas follow the cantonment board, and the rest of the city comes under the municipal corporation.',
			'faq_authority' => 'The Gujranwala Development Authority (GDA) approves building plans in its controlled area; DHA Gujranwala approves maps through its own office, and other areas come under the municipal corporation.',
			'notes' => array(
				'<strong>Close to Lahore:</strong> steel and most materials come from the same Lahore and GT Road suppliers, so material prices are close to Lahore\'s, while labour is cheaper.',
				'<strong>Brick kilns nearby:</strong> the Gujranwala and Sheikhupura belt has many brick kilns. Ask for first-class (awwal) bricks and count a few loads; mixed loads are common.',
				'<strong>Low-lying areas:</strong> in parts of the city water collects after heavy rain, so raise the plinth and use a proper damp-proof course.',
				'<strong>Overseas families:</strong> many houses are built for owners living abroad. If you cannot visit the site, ask for weekly photos and pay the contractor stage by stage.',
			),
			'compare' => array( 'lahore', 'sargodha' ),
			'refs' => array( 'pbs', 'pec' ),
		),
		'sargodha' => array(
			'card' => '5 & 10 Marla costs, cantonment and city approvals',
			'plots' => 'Sargodha plots are sold in Marla and Kanal. Many plots on revenue land use the 272.25 sq ft Marla, while approved housing schemes mostly use 225 sq ft. Measure your plot or check the papers before you work out the covered area.',
			'authority' => 'In city areas, building plans are approved by the <strong>Municipal Corporation Sargodha</strong> (or the development authority, where one covers your area). Cantonment areas follow the <strong>Sargodha Cantonment Board</strong>, and approved private housing schemes approve maps through their own offices under Punjab rules.',
			'faq_authority' => 'In city areas the Municipal Corporation Sargodha (or the development authority, where one covers your area) approves building plans; cantonment areas follow the Sargodha Cantonment Board, and approved private schemes approve maps through their own offices.',
			'notes' => array(
				'<strong>Hot summers:</strong> Sargodha summers are long and hot, so roof insulation and cross-ventilation are worth budgeting for.',
				'<strong>Lower labour rates:</strong> labour in Sargodha is among the cheapest in our city list, so a house costs noticeably less per sq ft than in Lahore.',
				'<strong>Material transport:</strong> cement and steel usually come by road from plants and mills elsewhere in Punjab, so ask your dealer whether the price includes delivery to site.',
				'<strong>Check the Marla:</strong> because both Marla standards are common here, two "5 Marla" plots can differ by about 200 sq ft. Our <a href="' . esc_url( home_url( '/marla-kanal-standards-pakistan/' ) ) . '">Marla standards guide</a> explains the difference.',
			),
			'compare' => array( 'lahore', 'faisalabad' ),
			'refs' => array( 'pbs', 'pec' ),
		),
	);
}

/** Rank Math title + description for each v1.16 city page (used until the owner writes their own). */
function hcc_v116_seo_meta( $map ) {
	$y = hcc_year();
	$labels = hcc_city_labels();
	foreach ( array_keys( hcc_v116_city_facts() ) as $c ) {
		$L = $labels[ $c ];
		$comp = number_format( round( hcc_rate_per_sqft( 'complete', $c ) ) );
		$grey = number_format( round( hcc_rate_per_sqft( 'grey', $c ) ) );
		$lab = hcc_city_labour_rates( $c );
		$map[ hcc_city_page_slug( $c ) ] = array(
			'title' => 'Construction Cost in ' . $L . ' ' . $y . ': PKR ' . $comp . '/Sq Ft (Labour Rate)',
			'desc'  => $L . ' mein ghar banane ka kharcha: PKR ' . $comp . '/sq ft complete, PKR ' . $grey . ' grey, labour PKR ' . number_format( $lab['standard'] ) . '/sq ft (' . $y . '). Cement rate, 5 & 10 Marla cost + free calculator.',
		);
	}
	return $map;
}

/** City plot rows (label, plot sq ft, storeys) for the v1.16 cities. */
function hcc_v116_city_plot_defs() {
	$std = array( array( '5 Marla', 1125, 1 ), array( '10 Marla', 2250, 2 ), array( '1 Kanal', 4500, 2 ) );
	$two = array( array( '5 Marla', 1125, 2 ), array( '10 Marla', 2250, 2 ), array( '1 Kanal', 4500, 2 ) );
	return array( 'rawalpindi' => $two, 'faisalabad' => $std, 'multan' => $std, 'peshawar' => $two, 'gujranwala' => $std, 'sargodha' => $std );
}

/** [hcc_city_labour city="peshawar"] — labour-only and cement rates for one city. */
function hcc_sc_city_labour( $atts ) {
	$a = shortcode_atts( array( 'city' => 'lahore' ), $atts );
	$labels = hcc_city_labels();
	$c = isset( $labels[ $a['city'] ] ) ? $a['city'] : 'lahore';
	$lab = hcc_city_labour_rates( $c );
	$cem = hcc_city_cement_rates();
	$cm = isset( $cem[ $c ] ) ? $cem[ $c ] : null;
	$rows = array(
		array( 'Grey structure labour (theka) — economy', 'PKR&nbsp;' . number_format( $lab['economy'] ) . ' / sq ft' ),
		array( 'Grey structure labour (theka) — standard', 'PKR&nbsp;' . number_format( $lab['standard'] ) . ' / sq ft' ),
		array( 'Grey structure labour (theka) — premium', 'PKR&nbsp;' . number_format( $lab['premium'] ) . ' / sq ft' ),
		array( 'Finishing labour (tiles, plaster, paint, fixing) — standard', 'PKR&nbsp;' . number_format( $lab['finish'] ) . ' / sq ft' ),
	);
	if ( $cm ) {
		$rows[] = array( 'Cement (50 kg bag)', 'PKR&nbsp;' . number_format( $cm['rate'] ) . ' / bag' );
	}
	$m = hcc_city_default_rates( $c );
	$rows[] = array( 'Bricks (first class)', 'PKR&nbsp;' . number_format( $m['bricksPer1000'] ) . ' / 1,000' );
	$rows[] = array( 'Sand', 'PKR&nbsp;' . number_format( $m['sand'] ) . ' / cft' );
	$rows[] = array( 'Crush / bajri', 'PKR&nbsp;' . number_format( $m['crush'] ) . ' / cft' );
	$src = $cm && $cm['own'] ? esc_html( $cm['source'] ) . ( $cm['date'] ? ', ' . esc_html( date_i18n( 'j F Y', strtotime( $cm['date'] . ' 12:00:00' ) ) ) : '' ) : 'our planning rate adjusted by the gap between ' . esc_html( $labels[ $c ] ) . ' and the national average in Pakistan Bureau of Statistics weekly city prices';
	return hcc_table( array( esc_html( $labels[ $c ] ) . ' rate', 'Rate (' . esc_html( hcc_rates_year() ) . ')' ), $rows )
		. '<p class="hint">Labour-only rates per sq ft of covered area: you buy the material and the thekedar supplies the labour. Cement: ' . $src . '. Bricks, sand and crush: Pakistan Bureau of Statistics city survey, ' . esc_html( hcc_city_materials_month() ) . '. The calculator above uses these rates when you pick ' . esc_html( $labels[ $c ] ) . '.</p>';
}
add_shortcode( 'hcc_city_labour', 'hcc_sc_city_labour' );

/**
 * v1.19.1 — cities where the survey price of sand and crush is under half of
 * Lahore's (Hyderabad: PKR 29 and 49 per cft). The price is what the bureau
 * reports, so it is used, with a plain warning to check it locally.
 */
function hcc_low_aggregate_note( $only = '' ) {
	$all = hcc_city_material_rates();
	$names = array();
	foreach ( hcc_city_labels() as $k => $l ) {
		if ( ( $only && $only !== $k ) || ! isset( $all[ $k ] ) ) continue;
		if ( $all[ $k ]['sand'] < $all['lahore']['sand'] / 2 && $all[ $k ]['crush'] < $all['lahore']['crush'] / 2 ) $names[] = $l;
	}
	return $names ? ' Sand and crush in ' . implode( ' and ', $names ) . ' are far cheaper in the bureau\'s survey than in the other cities; ask a local dealer for the delivered price before you budget.' : '';
}

/** [hcc_city_labour_table] — every city: cement per bag and labour per sq ft. */
function hcc_sc_city_labour_table() {
	$rows = array();
	foreach ( hcc_city_labels() as $k => $l ) {
		$lab = hcc_city_labour_rates( $k );
		$m = hcc_city_default_rates( $k );
		$name = in_array( $k, hcc_city_page_cities(), true ) && hcc_page_exists( hcc_city_page_slug( $k ) ) ? '<a href="' . esc_url( hcc_page_url( hcc_city_page_slug( $k ) ) ) . '">' . esc_html( $l ) . '</a>' : esc_html( $l );
		$rows[] = array( $name, 'PKR&nbsp;' . number_format( $m['cement'] ), 'PKR&nbsp;' . number_format( $m['bricksPer1000'] ), 'PKR&nbsp;' . number_format( $m['sand'] ), 'PKR&nbsp;' . number_format( $m['crush'] ), 'PKR&nbsp;' . number_format( $lab['standard'] ), 'PKR&nbsp;' . number_format( $lab['finish'] ) );
	}
	return hcc_table( array( 'City', 'Cement / bag', 'Bricks / 1,000', 'Sand / cft', 'Crush / cft', 'Grey labour / sq ft', 'Finishing labour / sq ft' ), $rows )
		. '<p class="hint">Standard quality, labour only (theka labour). Cement prices follow the Pakistan Bureau of Statistics weekly city prices; bricks, sand and crush follow its monthly city survey (' . esc_html( hcc_city_materials_month() ) . '), and cement prices are from ' . esc_html( hcc_material_date_human( 'cement' ) ) . '.' . esc_html( hcc_low_aggregate_note() ) . '</p>';
}
add_shortcode( 'hcc_city_labour_table', 'hcc_sc_city_labour_table' );

function hcc_v116_page_definitions() {
	$u = function ( $k ) { return esc_url( home_url( '/' . trim( $k, '/' ) . ( $k ? '/' : '' ) ) ); };
	$home = esc_url( home_url( '/' ) );
	$y = hcc_year();
	$labels = hcc_city_labels();
	$lahore_c = hcc_rate_per_sqft( 'complete', 'lahore' );
	$defs = array();
	foreach ( hcc_v116_city_facts() as $c => $f ) {
		$L = $labels[ $c ];
		$comp = hcc_format_pkr( hcc_rate_per_sqft( 'complete', $c ) );
		$grey = hcc_format_pkr( hcc_rate_per_sqft( 'grey', $c ) );
		$first = hcc_v116_city_plot_defs()[ $c ][0];
		$e = hcc_estimate( $first[1], $first[2], 'complete', 'standard', $c );
		$eg = hcc_estimate( $first[1], $first[2], 'grey', 'standard', $c );
		$diff = ( 1 - hcc_rate_per_sqft( 'complete', $c ) / $lahore_c ) * 100;
		$vs = abs( $diff ) < 0.5 ? 'about the same as' : ( round( abs( $diff ) ) . '% ' . ( $diff > 0 ? 'cheaper than' : 'more expensive than' ) );
		$cem = hcc_city_cement_rate( $c );
		$nat = hcc_default_calc_rates()['cement'];
		$cem_vs = abs( $cem - $nat ) < 5 ? 'close to' : ( $cem < $nat ? 'below' : 'above' );
		$notes = '<li>' . implode( "</li>\n<li>", $f['notes'] ) . '</li>';
		$cmp = array();
		foreach ( $f['compare'] as $o ) $cmp[] = '<a href="' . $u( hcc_city_page_slug( $o ) ) . '">construction cost in ' . esc_html( $labels[ $o ] ) . '</a>';
		$cmp_html = implode( ' and ', $cmp );
		$storey_txt = 1 === $first[2] ? 'single storey' : 'double storey';
		$this_cov = number_format( $e['covered'] );
		$this_e = hcc_format_pkr( $e['grandTotal'] ) . ' (' . hcc_lakh_crore( $e['grandTotal'] ) . ')';
		$this_eg = hcc_format_pkr( $eg['grandTotal'] );
		$nat_fmt = number_format( $nat );
		$slab = esc_url( HCC_SLAB_SITE );
		$defs[ hcc_city_page_slug( $c ) ] = array(
			'title' => 'Construction Cost in ' . $L . ' (' . $y . '): Per Sq Ft Rates',
			'content' => <<<HTML
<p class="quick-answer-box"><strong>Quick answer:</strong> building a house in {$L} costs about <strong>{$comp} per sq ft</strong> for a standard-quality complete house and about <strong>{$grey} per sq ft</strong> for grey structure in {$y}, which is {$vs} Lahore. A {$storey_txt} {$first[0]} house ({$this_cov} sq ft covered) comes to roughly {$this_e} complete or {$this_eg} grey structure.</p>

[house_cost_calculator mode="calculator_only" variant="city-{$c}" city="{$c}" default_type="complete" faq="no"]

<h2>{$L} construction rates per sq ft</h2>
[hcc_city_rates city="{$c}"]

<h2>Labour rate and material prices in {$L}</h2>
<p>Most owners in {$L} either give the whole job to a contractor or hire a thekedar for labour only and buy the material themselves. The table shows the labour-only rate and the city's own material prices we use for {$L}. Its cement price is {$cem_vs} the national average of PKR {$nat_fmt} per bag.</p>
[hcc_city_labour city="{$c}"]

<h2>What do common {$L} plot sizes cost?</h2>
<p>{$f['plots']}</p>
[hcc_city_plots city="{$c}"]

<h2>Who approves building plans in {$L}?</h2>
<p>{$f['authority']} Fee schedules change often, so get the current one from the right office before you budget. The calculator's approval fee field is editable for this reason.</p>

<h2>What makes {$L} construction cost different?</h2>
<ul>
{$notes}
</ul>
<p>Compare with {$cmp_html}, see every city in the <a href="{$u('construction-cost-by-city')}">city-by-city cost table</a>, price the structure alone with the <a href="{$u('grey-structure-cost-calculator')}">grey structure calculator</a>, or work out your roof with the <a href="{$u('lanter-roof-slab-cost-pakistan')}">lanter cost calculator</a> (detailed slab estimates on our sister site <a href="{$slab}">SlabCostCalculator.com</a>).</p>

[hcc_faq variant="city-{$c}"]
HTML
		);
	}
	return $defs;
}

/** Create the v1.16 city pages that don't exist yet, as live [hcc_page] content. Never touches an existing page. */
function hcc_ensure_v116_pages() {
	$owner = get_user_by( 'email', HCC_OWNER_EMAIL );
	$created = array();
	foreach ( hcc_v116_page_definitions() as $slug => $def ) {
		if ( get_page_by_path( $slug ) ) continue;
		$id = wp_insert_post( array(
			'post_title' => $def['title'], 'post_name' => $slug, 'post_content' => hcc_live_page_shortcode_text( $slug ),
			'post_status' => 'publish', 'post_type' => 'page', 'post_author' => $owner ? $owner->ID : 1,
			'comment_status' => 'closed', 'ping_status' => 'closed',
		) );
		if ( $id && ! is_wp_error( $id ) ) $created[] = $slug;
	}
	if ( $created ) hcc_log( 'v1.16.0: created ' . count( $created ) . ' new city page(s): ' . implode( ', ', $created ) );
}
