<?php
/**
 * v1.16.0 — "Roman Urdu mein jawab": a short, plain answer in Roman Urdu on
 * every guide page. Google AI Mode and AI Overviews increasingly get follow-up
 * questions such as "urdu mein batao" or "5 marla ghar kitne ka banega"; a
 * compact Roman Urdu summary with the page's own numbers gives them a direct
 * passage to quote.
 *
 * This is page text only. It adds no FAQ schema (the Roman Urdu FAQs from
 * v1.14 stay the only Roman Urdu FAQPage entries), and it repeats no FAQ
 * question: it gives the totals, per sq ft rates, labour rates, city gaps and
 * price sensitivity. Every number comes from the calculator engine.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

function hcc_ru_lakh( $n ) {
	return 'PKR ' . hcc_lakh_crore( $n );
}
function hcc_ru_pkr( $n ) {
	return 'PKR ' . number_format( round( $n ) );
}
/** "Peshawar mein 38.2 lakh, Karachi mein 41 lakh aur Islamabad mein 44 lakh". */
function hcc_ru_city_list( $plot, $storeys, $cities = array( 'peshawar', 'karachi', 'islamabad' ) ) {
	$labels = hcc_city_labels();
	$parts = array();
	foreach ( $cities as $c ) $parts[] = $labels[ $c ] . ' mein ' . hcc_ru_lakh( hcc_estimate( $plot, $storeys, 'complete', 'standard', $c )['grandTotal'] );
	$last = array_pop( $parts );
	return implode( ', ', $parts ) . ' aur ' . $last;
}
/** Cheapest and dearest city for a type, for "X se Y tak" lines. */
function hcc_ru_city_range( $type = 'complete' ) {
	$labels = hcc_city_labels();
	$r = array();
	foreach ( array_keys( $labels ) as $c ) $r[ $c ] = hcc_rate_per_sqft( $type, $c );
	asort( $r );
	$keys = array_keys( $r );
	$lo = reset( $keys ); $hi = end( $keys );
	return array( 'lo' => $labels[ $lo ], 'lo_rate' => $r[ $lo ], 'hi' => $labels[ $hi ], 'hi_rate' => $r[ $hi ] );
}

/**
 * The answer for a page: array( 'lead' => one-sentence answer, 'items' => bullet lines ).
 * Lines may hold links; everything else is escaped when rendered.
 */
function hcc_roman_urdu_answer( $key ) {
	$y = hcc_year();
	$r = hcc_default_calc_rates();
	$labels = hcc_city_labels();
	$link = function ( $slug, $text ) { return '<a href="' . esc_url( home_url( '/' . $slug . '/' ) ) . '">' . esc_html( $text ) . '</a>'; };
	$calc_line = 'Apne shehar, plot aur quality ka hisaab upar wale calculator mein lagayein; result ki material list WhatsApp par thekedar ko bhej sakte hain.';
	$sizes = hcc_plot_sizes();
	$variant = preg_replace( '/-house-construction-cost$/', '', $key );

	if ( isset( $sizes[ $variant ] ) && $variant !== $key ) {
		list( $label, $plot, $st ) = $sizes[ $variant ];
		$c = hcc_estimate( $plot, $st ); $g = hcc_estimate( $plot, $st, 'grey' );
		$cem100 = round( $g['qty']['cementBags'] ) * 100;
		$steel10 = round( $g['qty']['steelKg'] ) * 10;
		return array(
			'lead' => $label . ' ka ' . ( 1 === $st ? 'single storey' : 'double storey' ) . ' ghar ' . $y . ' mein taqreeban ' . hcc_ru_lakh( $c['grandTotal'] ) . ' mein mukammal banta hai, aur sirf grey structure taqreeban ' . hcc_ru_lakh( $g['grandTotal'] ) . ' mein (Lahore rates, standard quality).',
			'items' => array(
				'Per sq ft rate: mukammal ghar ' . hcc_ru_pkr( $c['costPerSqft'] ) . ' aur grey structure ' . hcc_ru_pkr( $g['costPerSqft'] ) . ' per sq ft (' . number_format( $c['covered'] ) . ' sq ft covered area).',
				'Sirf labour (theka) par: grey structure ki mazdoori taqreeban ' . hcc_ru_lakh( $g['items']['structureLabour'] ) . ' banti hai; cement, sariya aur eenten aap khud khareedte hain.',
				'Doosre shehron mein yahi mukammal ghar: ' . hcc_ru_city_list( $plot, $st ) . '.',
				'Cement ki bori PKR 100 mehngi ho to kharcha taqreeban ' . hcc_ru_pkr( $cem100 ) . ' barhta hai; sariya PKR 10 per kg mehnga ho to taqreeban ' . hcc_ru_pkr( $steel10 ) . '.',
				$calc_line,
			),
		);
	}
	if ( 0 === strpos( $key, 'construction-cost-' ) && isset( $labels[ substr( $key, 18 ) ] ) ) {
		$city = substr( $key, 18 );
		$L = $labels[ $city ];
		$lab = hcc_city_labour_rates( $city );
		$m = hcc_city_default_rates( $city );
		$diff = ( 1 - hcc_rate_per_sqft( 'complete', $city ) / hcc_rate_per_sqft( 'complete', 'lahore' ) ) * 100;
		$items = array(
			'Sirf labour (theka) ka rate: grey structure ' . hcc_ru_pkr( $lab['standard'] ) . ' per sq ft (economy ' . hcc_ru_pkr( $lab['economy'] ) . ', premium ' . hcc_ru_pkr( $lab['premium'] ) . '), aur finishing ki mazdoori ' . hcc_ru_pkr( $lab['finish'] ) . ' per sq ft.',
			$L . ' mein cement ki bori taqreeban ' . hcc_ru_pkr( hcc_city_cement_rate( $city ) ) . ' ki hai (PBS ki haftawar shehar-war qeemat ke mutabiq). Eenten ' . hcc_ru_pkr( $m['bricksPer1000'] ) . ' per hazar, ret ' . hcc_ru_pkr( $m['sand'] ) . ' aur bajri ' . hcc_ru_pkr( $m['crush'] ) . ' per cft hain (PBS survey, ' . hcc_city_materials_month() . ').',
			'5 marla single storey mukammal ghar: ' . hcc_ru_lakh( hcc_estimate( 1125, 1, 'complete', 'standard', $city )['grandTotal'] ) . '; 10 marla double storey: ' . hcc_ru_lakh( hcc_estimate( 2250, 2, 'complete', 'standard', $city )['grandTotal'] ) . '.',
		);
		if ( 'lahore' !== $city ) {
			// v1.19.0: name the bigger cause of the gap, local material prices or labour, from the engine.
			$gap = hcc_rate_per_sqft( 'complete', 'lahore' ) - hcc_rate_per_sqft( 'complete', $city );
			$mat = function ( $c ) { $i = hcc_estimate( 0, 1, 'grey', 'standard', $c, 1000 )['items']; return ( $i['cement'] + $i['bricks'] + $i['sandCrush'] ) / 1000; };
			$mat_gap = $mat( 'lahore' ) - $mat( $city );
			$why = ( $gap * $mat_gap > 0 && abs( $mat_gap ) > abs( $gap ) / 2 ) ? 'zyada tar material (cement, eent, ret, bajri) ki ' . ( $mat_gap > 0 ? 'sasti' : 'mehngi' ) . ' qeemat ki wajah se' : 'zyada tar labour ke rate ke farq ki wajah se';
			$items[] = $L . ' mein ghar banana Lahore se taqreeban ' . round( abs( $diff ) ) . '% ' . ( $diff >= 0 ? 'sasta' : 'mehnga' ) . ' parta hai, ' . $why . '.';
		}
		$items[] = $calc_line;
		return array(
			'lead' => $L . ' mein ' . $y . ' mein ghar banane ka rate: mukammal ghar taqreeban ' . hcc_ru_pkr( hcc_rate_per_sqft( 'complete', $city ) ) . ' per sq ft aur grey structure taqreeban ' . hcc_ru_pkr( hcc_rate_per_sqft( 'grey', $city ) ) . ' per sq ft (standard quality).',
			'items' => $items,
		);
	}
	switch ( $key ) {
		case 'home':
			$rg = hcc_ru_city_range();
			return array(
				'lead' => $y . ' mein Pakistan mein ghar banane ka kharcha taqreeban ' . hcc_ru_pkr( hcc_rate_per_sqft( 'complete' ) ) . ' per sq ft (mukammal) aur ' . hcc_ru_pkr( hcc_rate_per_sqft( 'grey' ) ) . ' per sq ft (grey structure) hai, Lahore rates aur standard quality par.',
				'items' => array(
					'5 marla single storey: ' . hcc_ru_lakh( hcc_estimate( 1125, 1 )['grandTotal'] ) . '; 10 marla double storey: ' . hcc_ru_lakh( hcc_estimate( 2250, 2 )['grandTotal'] ) . '; 1 kanal double storey: ' . hcc_ru_lakh( hcc_estimate( 4500, 2 )['grandTotal'] ) . ' (mukammal ghar).',
					'Shehar ke hisaab se rate ' . $rg['lo'] . ' mein ' . hcc_ru_pkr( $rg['lo_rate'] ) . ' se ' . $rg['hi'] . ' mein ' . hcc_ru_pkr( $rg['hi_rate'] ) . ' per sq ft tak hai. Sab shehar: ' . $link( 'construction-cost-by-city', 'shehar-war rates' ) . '.',
					'Aaj ke rates: cement ' . hcc_ru_pkr( $r['cement'] ) . ' per bori, sariya ' . hcc_ru_pkr( $r['steel'] ) . ' per kg.',
					$calc_line,
				),
			);
		case 'grey-structure-cost-calculator':
			$rg = hcc_ru_city_range( 'grey' );
			$g5 = hcc_estimate( 1125, 1, 'grey' ); $g10 = hcc_estimate( 2250, 2, 'grey' );
			return array(
				'lead' => 'Grey structure ' . $y . ' mein Lahore mein taqreeban ' . hcc_ru_pkr( hcc_rate_per_sqft( 'grey' ) ) . ' per sq ft mein banta hai (material aur labour dono, standard quality).',
				'items' => array(
					'5 marla single storey ka grey structure ' . hcc_ru_lakh( $g5['grandTotal'] ) . ', aur 10 marla double storey ' . hcc_ru_lakh( $g10['grandTotal'] ) . '.',
					'Shehar ke hisaab se: ' . $rg['lo'] . ' mein ' . hcc_ru_pkr( $rg['lo_rate'] ) . ' se ' . $rg['hi'] . ' mein ' . hcc_ru_pkr( $rg['hi_rate'] ) . ' per sq ft tak.',
					'Grey structure ke kharche mein sab se bara hissa sariye ka hai, phir eent, cement aur mazdoori ka; aaj ke rates: cement ' . hcc_ru_pkr( $r['cement'] ) . ' per bori, sariya ' . hcc_ru_pkr( $r['steel'] ) . ' per kg.',
					$calc_line,
				),
			);
		case 'double-storey-house-construction-cost':
			$s5 = hcc_estimate( 1125, 1 ); $d5 = hcc_estimate( 1125, 2 ); $s10 = hcc_estimate( 2250, 1 ); $d10 = hcc_estimate( 2250, 2 );
			return array(
				'lead' => 'Double storey ghar ka kharcha single storey se taqreeban dugna hota hai, kyun ke covered area dugna ho jata hai; grey structure ka per sq ft rate taqreeban 3% aur mukammal ghar ka sirf taqreeban ' . hcc_storey_complete_premium() . '% zyada hota hai.',
				'items' => array(
					'5 marla: single storey ' . hcc_ru_lakh( $s5['grandTotal'] ) . ', double storey ' . hcc_ru_lakh( $d5['grandTotal'] ) . '.',
					'10 marla: single storey ' . hcc_ru_lakh( $s10['grandTotal'] ) . ', double storey ' . hcc_ru_lakh( $d10['grandTotal'] ) . '.',
					'Doosri manzil par foundation aur plot ka kharcha dobara nahi lagta, is liye zameen mehngi ho to double storey behtar sauda hai.',
					$calc_line,
				),
			);
		case '120-sq-yard-house-construction-cost-karachi':
			$k = hcc_estimate( 1080, 2, 'complete', 'standard', 'karachi' ); $kg = hcc_estimate( 1080, 2, 'grey', 'standard', 'karachi' );
			return array(
				'lead' => 'Karachi mein 120 gaz ka ground + 1 ghar ' . $y . ' mein taqreeban ' . hcc_ru_lakh( $k['grandTotal'] ) . ' mein mukammal banta hai, aur grey structure taqreeban ' . hcc_ru_lakh( $kg['grandTotal'] ) . ' mein.',
				'items' => array(
					'Karachi ka rate: mukammal ' . hcc_ru_pkr( hcc_rate_per_sqft( 'complete', 'karachi' ) ) . ' aur grey ' . hcc_ru_pkr( hcc_rate_per_sqft( 'grey', 'karachi' ) ) . ' per sq ft.',
					'Sirf ground floor banayein to taqreeban ' . hcc_ru_lakh( hcc_estimate( 1080, 1, 'complete', 'standard', 'karachi' )['grandTotal'] ) . '.',
					'Karachi mein cement ki bori taqreeban ' . hcc_ru_pkr( hcc_city_cement_rate( 'karachi' ) ) . ' ki hai.',
					$calc_line,
				),
			);
		case 'lanter-roof-slab-cost-pakistan':
			$q = hcc_lanter_qty( 1000 );
			$f5 = hcc_plot_lanter_figures( 5 ); $f10 = hcc_plot_lanter_figures( 10 );
			return array(
				'lead' => '5 inch lanter (1:2:4) ka sirf material taqreeban ' . hcc_ru_pkr( $q['per_sqft'] ) . ' per sq ft parta hai; labour aur shuttering alag.',
				'items' => array(
					'Shuttering ka andaza PKR ' . hcc_shuttering_data()['low'] . '–' . hcc_shuttering_data()['high'] . ' per sq ft hai. Rate material, manzil aur site ke hisaab se badalta hai, is liye 2-3 quotes zaroor lein.',
					'5 marla ghar ka lanter (' . number_format( $f5['area'] ) . ' sq ft): material taqreeban ' . hcc_ru_lakh( $f5['q']['material'] ) . ', jis mein ' . number_format( round( $f5['q']['cement'] ) ) . ' bori cement aur ' . number_format( round( $f5['q']['steel'] ) ) . ' kg sariya.',
					'10 marla ek manzil ka lanter (' . number_format( $f10['area'] ) . ' sq ft): material taqreeban ' . hcc_ru_lakh( $f10['q']['material'] ) . '.',
					'Beams, 6 inch slab aur doosre mix ke saath tafseeli hisaab hamari sister site <a href="' . esc_url( HCC_SLAB_SITE ) . '">SlabCostCalculator.com</a> par lagayein.',
				),
			);
		case 'cement-rate-today-pakistan':
		case 'construction-material-rates':
			$parts = array();
			foreach ( array( 'lahore', 'karachi', 'islamabad', 'peshawar', 'multan', 'faisalabad' ) as $c ) $parts[] = $labels[ $c ] . ' ' . hcc_ru_pkr( hcc_city_cement_rate( $c ) );
			$bags5 = hcc_estimate( 1125, 1, 'grey' )['qty']['cementBags'];
			$items = array(
				'Shehar-war cement ki bori: ' . implode( ', ', $parts ) . ' (PBS haftawar qeemat).',
				'5 marla single storey ghar mein taqreeban ' . number_format( round( $bags5 ) ) . ' bori cement lagti hai; bori PKR 100 mehngi ho to kharcha ' . hcc_ru_pkr( round( $bags5 ) * 100 ) . ' barhta hai.',
			);
			if ( 'construction-material-rates' === $key ) {
				array_unshift( $items, 'Sariya ' . hcc_ru_pkr( $r['steel'] ) . ' per kg, eenten ' . hcc_ru_pkr( $r['bricksPer1000'] ) . ' per hazar, ret ' . hcc_ru_pkr( $r['sand'] ) . ' aur bajri ' . hcc_ru_pkr( $r['crush'] ) . ' per cft.' );
			}
			$items[] = 'Khareedne se pehle 2 se 3 dealers se aaj ka rate zaroor poochein.';
			return array(
				'lead' => 'Aaj cement ki ek bori (50 kg) taqreeban ' . hcc_ru_pkr( $r['cement'] ) . ' ki hai, mulk bhar ki ausat (rates ' . hcc_material_date_human( 'cement' ) . ').',
				'items' => $items,
			);
		case 'steel-saria-rate-today':
			$k5 = hcc_estimate( 1125, 1, 'grey' )['qty']['steelKg']; $k10 = hcc_estimate( 2250, 2, 'grey' )['qty']['steelKg'];
			return array(
				'lead' => 'Aaj sariya (Grade 60) taqreeban ' . hcc_ru_pkr( $r['steel'] ) . ' per kg hai, yani ' . hcc_ru_pkr( $r['steel'] * 40 ) . ' per man aur ' . hcc_ru_pkr( $r['steel'] * 1000 ) . ' per ton (rates ' . hcc_material_date_human( 'steel' ) . ').',
				'items' => array(
					'5 marla single storey ghar mein taqreeban ' . number_format( round( $k5 ) ) . ' kg sariya lagta hai, aur 10 marla double storey mein ' . number_format( round( $k10 ) ) . ' kg.',
					'Sariya PKR 10 per kg mehnga ho to 5 marla ka kharcha taqreeban ' . hcc_ru_pkr( $k5 * 10 ) . ' barhta hai.',
					'Mill ka naam aur grade bill par likhwayein, aur ek do sariye taul kar check karein.',
				),
			);
		case 'marla-kanal-standards-pakistan':
			return array(
				'lead' => 'Zyada tar societies mein 1 marla 225 sq ft ka hota hai, lekin purane revenue record (patwari) mein 272.25 sq ft ka; 1 kanal hamesha 20 marla hota hai.',
				'items' => array(
					'5 marla: 1,125 sq ft (225 wala) ya 1,361 sq ft (272.25 wala). 10 marla: 2,250 ya 2,722.5 sq ft.',
					'1 kanal: 4,500 se 5,445 sq ft, marla ke standard ke hisaab se.',
					'Ghar ka kharcha covered area par lagta hai, is liye apne plot ka sahi marla pehle confirm karein.',
				),
			);
		case 'construction-cost-by-city':
			$rg = hcc_ru_city_range();
			return array(
				'lead' => $y . ' mein mukammal ghar ka rate ' . $rg['lo'] . ' mein taqreeban ' . hcc_ru_pkr( $rg['lo_rate'] ) . ' se ' . $rg['hi'] . ' mein ' . hcc_ru_pkr( $rg['hi_rate'] ) . ' per sq ft tak hai (standard quality).',
				'items' => array(
					'Lahore ' . hcc_ru_pkr( hcc_rate_per_sqft( 'complete', 'lahore' ) ) . ', Karachi ' . hcc_ru_pkr( hcc_rate_per_sqft( 'complete', 'karachi' ) ) . ', Rawalpindi ' . hcc_ru_pkr( hcc_rate_per_sqft( 'complete', 'rawalpindi' ) ) . ', Peshawar ' . hcc_ru_pkr( hcc_rate_per_sqft( 'complete', 'peshawar' ) ) . ' per sq ft.',
					'Shehron mein farq zyada tar labour ke rate aur cement, eent, ret aur bajri ki maqami qeemat ki wajah se hai.',
					'Har shehar ka labour rate aur material ki qeemat upar wali table mein hai.',
				),
			);
	}
	return array();
}

function hcc_roman_urdu_html( $key ) {
	$a = hcc_roman_urdu_answer( $key );
	if ( empty( $a['lead'] ) ) return '';
	$allowed = array( 'a' => array( 'href' => true ) );
	$h = '<section class="ru-answer" lang="ur-Latn" aria-labelledby="ru-answer-h"><h2 id="ru-answer-h">Roman Urdu mein jawab</h2>';
	$h .= '<p class="ru-lead">' . wp_kses( $a['lead'], $allowed ) . '</p><ul>';
	foreach ( $a['items'] as $i ) $h .= '<li>' . wp_kses( $i, $allowed ) . '</li>';
	return $h . '</ul></section>';
}

/** Insert the block just before the FAQ (or at the end of the page content). */
function hcc_add_roman_urdu_answer( $content ) {
	if ( is_admin() || ! in_the_loop() || ! is_main_query() || is_feed() || get_query_var( 'hcc_embed' ) ) return $content;
	$key = hcc_page_key();
	if ( ! $key ) return $content;
	$block = hcc_roman_urdu_html( $key );
	if ( '' === $block ) return $content;
	$pos = strpos( $content, '<section id="faq-section"' );
	if ( 'home' === $key ) $block = '<section class="static-page"><div class="card">' . $block . '</div></section>';
	return false === $pos ? $content . $block : substr( $content, 0, $pos ) . $block . substr( $content, $pos );
}
add_filter( 'the_content', 'hcc_add_roman_urdu_answer', 19 );
