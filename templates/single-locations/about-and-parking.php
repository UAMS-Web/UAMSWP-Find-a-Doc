<?php

/**
 * Set by the template that includes this part, which runs in that template's scope (#1713).
 *
 * @var string $about_section_title
 * @var string|false|null $location_about
 * @var string|false|null $location_affiliation
 * @var string|false|null $location_direction
 * @var bool $location_hides_address
 * @var LocationHoursGroup $location_hours_group
 * @var string|false|null $location_parking
 * @var string $location_youtube_link
 * @var float|int|string $map_lat
 * @var float|int|string $map_lng
 * @var string $page_title
 * @var string $page_title_phrase
 * @var array{lat: float|int|string, lng: float|int|string}|false|null $parking_map
 * @var string|false|null $prescription
 * @var bool $show_about_section
 * @var bool $show_parking_section
 */

// Begin About Section
if ($show_about_section) {
    ?>
		<section class="uams-module bg-auto" id="description">
			<div class="container-fluid">
				<div class="row">
					<div class="col-xs-12">
						<h2 class="module-title"><span class="title"><?php echo esc_html(uamswp_fad_str($about_section_title)); ?></span></h2>
						<div class="module-body">
							<?php echo uamswp_fad_rich_text($location_about); ?>
							<?php if ($location_youtube_link) { ?>
								<?php if (function_exists('lyte_preparse')) {
								    echo '<div class="alignwide">';
								    /** @var string $youtube_embed */
								    $youtube_embed = lyte_parse(str_replace(['https:', 'http:'], 'httpv:', $location_youtube_link));
								    echo $youtube_embed; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WP YouTube Lyte builds the player markup and escapes the address in it.
								    echo '</div>';
								} else {
								    echo '<div class="alignwide wp-block-embed is-type-video embed-responsive embed-responsive-16by9">';
								    echo wp_oembed_get($location_youtube_link); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The embed markup comes from WordPress' oEmbed, which filters it.
								    echo '</div>';
								} ?>
							<?php }
							if ($location_affiliation) {
							    if ($location_about || $prescription) {
							        echo '<h3 id="affiliation">Affiliation</h3>';
							    }
							    echo uamswp_fad_rich_text($location_affiliation);
							}
    if ($prescription) {
        if ($location_about || $location_affiliation) {
            echo '<h3 id="prescription-info">Prescription Information</h3>';
        }
        echo uamswp_fad_rich_text($prescription);
    } ?>
						</div>
					</div>
				</div>
			</div>
		</section>
	<?php } // endif
// End About Section

// Begin Schedule Section: hours that vary, shown on a LiveWhale calendar (#1747). The calendar loads in the browser,
// so the page cannot tell whether it has events; an ID is the only condition.
$location_calendar_id = uamswp_fad_location_calendar_id($location_hours_group);
if ($location_calendar_id) { ?>
		<section class="uams-module bg-auto" id="schedule">
			<div class="container-fluid">
				<div class="row">
					<div class="col-xs-12">
						<h2 class="module-title"><span class="title"><?php echo esc_html($page_title); ?> Schedule</span></h2>
						<div class="module-body">
							<div class="lwcw" data-options="id=<?php echo absint($location_calendar_id); ?>&amp;format=html"></div>
							<script type="text/javascript" id="lw_lwcw" src="https://calendar.uams.edu/livewhale/theme/core/scripts/lwcw.js"></script>
						</div>
					</div>
				</div>
			</div>
		</section>
	<?php } // endif
// End Schedule Section

// Begin Parking and Directions Section
if ($show_parking_section) { ?>
		<section class="uams-module bg-auto" id="parking-info">
			<div class="container-fluid">
				<div class="row">
					<div class="col-xs-12<?php echo $parking_map ? ' col-md-6' : ''  ?>">
						<?php if ($parking_map) { ?>
							<div class="module-body">
							<h2><?php echo $location_parking ? 'Parking Information' : 'Directions From the Parking Area'; // Display parking heading if parking has value. Otherwise, display directions heading.?></h2>
						<?php } else { ?>
							<h2 class="module-title"><span class="title"><?php echo $location_parking ? 'Parking Information' : 'Directions From the Parking Area'; // Display parking heading if parking has value. Otherwise, display directions heading.?></span></h2>
							<div class="module-body">
						<?php } // endif?>
							<?php echo uamswp_fad_rich_text($location_parking); ?>
							<?php if ($parking_map) { ?>
								<a class="btn btn-primary" href="https://www.google.com/maps/dir/Current+Location/<?php echo esc_attr(uamswp_fad_str($parking_map['lat'])); ?>,<?php echo esc_attr(uamswp_fad_str($parking_map['lng'])); ?>" target="_blank" aria-label="Get directions to the parking area" data-typetitle="Get directions to the parking area">Get Directions</a>
							<?php } // endif?>
							<?php echo $location_parking && $location_direction ? '<h3>Directions From the Parking Area</h3>' : ''; // Display the directions heading here if there is a value for parking.?>
							<?php echo uamswp_fad_rich_text($location_direction); ?>
						</div>
					</div>
					<?php if ($parking_map) { ?>
						<div class="col-xs-12 col-md-6 parking-map-container">
							<div class="embed-responsive embed-responsive-16by9" id="map"></div>
							<script type='text/javascript'>
								/*-- Function to create encode SVG  --*/
								/* colors needd to be hex code without # */
								// createSVGIcon("9d2235", "222", "whitetext", "1");
								var createSVGIcon = function(fillColor,strokeColor,labelClass,labelText) {
									var svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 19 27.77" aria-labelledby="pinTitle" role="img"><title id="mapTitle">Basic Map Pin</title><path d="M9.5,26.26l.57-.65c.29-.4,7.93-9.54,7.93-15.67A8.75,8.75,0,0,0,9.5,1,8.75,8.75,0,0,0,1,9.94c0,6,7.54,15.27,7.93,15.67l.57.65Z" fill="#'+ fillColor +'" stroke="#'+ strokeColor +'" stroke-miterlimit="10" stroke-width="1"/></svg>';
									var encoded = window.btoa(svg);
									var backgroundImage = "background-image: url(data:image/svg+xml;base64,"+encoded+")";
									return '<div style="'+ backgroundImage +'" class="'+ labelClass +'">'+ labelText +'</div>';
								}
								/* Function to create divIcon for leaflet map */
								// createLabelIcon("leaflet-icon","A");
								var createLabelIcon = function(labelClass,labelText){
									return L.divIcon({
										className: labelClass,
										html: labelText,
										iconSize: new L.Point(28, 41),
										iconAnchor: new L.Point(14, 43),
										popupAnchor: [0, -43]
									})
								}
								var map = new L.Map('map', {center: new L.LatLng(<?php echo floatval($parking_map['lat']); ?>, <?php echo floatval($parking_map['lng']); ?>), zoom: 16 });
								map.attributionControl.setPrefix(''); // Don't show the 'Powered by Leaflet' text.
								// for all possible values and explanations see "Template Parameters" in https://msdn.microsoft.com/en-us/library/ff701716.aspx
								// L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, }).addTo(map);
								// var imagerySet = "Road"; // AerialWithLabels | Birdseye | BirdseyeWithLabels | Road
								// var bing = new L.BingLayer("AnCRy0VpPMDzYT6rOBqqqCNvNbUWvdSOv8zrQloRCGFnJZU28JK3c6cQkCMAHtCd", {type: imagerySet});
								// map.addLayer(bing);
								L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
									maxZoom: 19,
									attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
								}).addTo(map);
								/* [lat, lon, fillColor, strokeColor, labelClass, iconText, popupText] */
								var markers = [
									// example [ 34.74376029995541, -92.31828863640054, "00F","000","white","A","I am a blue icon." ],
									<?php if (! $location_hides_address) { // A mobile unit's pin is left out (#1725)?>
									[ <?php echo floatval($map_lat); ?>, <?php echo floatval($map_lng); ?>, "9d2235","222", "transparentwhite", '1', 'Clinic<br/><a href="https://www.google.com/maps/dir/Current+Location/<?php echo esc_attr(uamswp_fad_str($map_lat)); ?>,<?php echo esc_attr(uamswp_fad_str($map_lng)); ?>" target="_blank" aria-label="Get directions to <?php echo esc_js($page_title_phrase); ?>" data-typetitle="Get directions to the clinic">Get Directions</a>' ],
									<?php } // endif $location_hides_address?>
									[ <?php echo floatval($parking_map['lat']); ?>, <?php echo floatval($parking_map['lng']); ?>, "9d2235","222", "transparentwhite", '<?php echo $location_hides_address ? '1' : '2'; ?>', 'Parking<br/><a href="https://www.google.com/maps/dir/Current+Location/<?php echo esc_attr(uamswp_fad_str($parking_map['lat'])); ?>,<?php echo esc_attr(uamswp_fad_str($parking_map['lng'])); ?>" target="_blank" aria-label="Get directions to the parking area" data-typetitle="Get directions to the parking area">Get Directions</a>' ]
								]
								//Loop through the markers array
								var markerArray = [];
								for (var i=0; i<markers.length; i++) {
									var lat = markers[i][0];
									var lon = markers[i][1];
									var fillColor = markers[i][2];
									var strokeColor = markers[i][3];
									var labelClass = markers[i][4];
									var iconText = markers[i][5];
									var popupText = markers[i][6];
									var markerLocation = new L.LatLng(lat, lon);
									marker = new L.marker([lat, lon], { icon: createLabelIcon("leaflet-icon", createSVGIcon(fillColor,strokeColor,labelClass,iconText))});
									if (popupText)
										marker.bindPopup(popupText, { maxWidth: '240' });
									marker.addTo(map);
									markerArray.push(markerLocation);
								}
								group = new L.LatLngBounds(markerArray);
								if (markers.length > 1){
									map.fitBounds(group, {padding: [100, 75]});
								}
							</script>
							<div class="map-legend bg-info" aria-label="Legend for map">
								<ol data-categorytitle="Directions">
									<?php if (! $location_hides_address) { ?>
									<li>Clinic (<a href="https://www.google.com/maps/dir/Current+Location/<?php echo esc_attr(uamswp_fad_str($map_lat)); ?>,<?php echo esc_attr(uamswp_fad_str($map_lng)); ?>" target="_blank" aria-label="Get directions to <?php echo esc_attr($page_title_phrase); ?>" data-typetitle="Get directions to the clinic">Get Directions</a>)</li>
									<?php } // endif $location_hides_address?>
									<li>Parking (<a href="https://www.google.com/maps/dir/Current+Location/<?php echo esc_attr(uamswp_fad_str($parking_map['lat'])); ?>,<?php echo esc_attr(uamswp_fad_str($parking_map['lng'])); ?>" target="_blank" aria-label="Get directions to the parking area" data-typetitle="Get directions to the parking area">Get Directions</a>)</li>
								</ol>
							</div>
						</div>
					<?php } ?>
				</div>
			</div>
		</section>
	<?php } // endif
// End Parking and Directions Section
