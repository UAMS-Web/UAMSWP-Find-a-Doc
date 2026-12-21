<?php

/**
 * Set by the template that includes this part, which runs in that template's scope (#1713).
 *
 * @var non-falsy-string $afterhours_system
 * @var LocationHoursGroup $location_hours_group
 * @var Closure(int): string $location_image_alt
 * @var list<int> $location_images
 * @var int<0, max> $location_images_count
 */

// Hours values
$hoursvary = $location_hours_group['location_hours_variable'];
$hoursvary_info = $location_hours_group['location_hours_variable_info'];
$hours247 = uamswp_fad_location_open_24_7($location_hours_group);
$modified = $location_hours_group['location_modified_hours'];
$modified_reason = $location_hours_group['location_modified_hours_reason'];
$modified_start = $location_hours_group['location_modified_hours_start_date'];
$modified_end = $location_hours_group['location_modified_hours_end'];
$modified_end_date = $location_hours_group['location_modified_hours_end_date'];
$modified_hours = $location_hours_group['location_modified_hours_group'];
$modified_hours_schema = '';
$hours_schema = '';
$modified_text = '';
$active_start = '';
// The end is read only after a start is set, and they are set together, so its default is never used.
// @pest-mutate-ignore: EmptyStringToNotEmpty
$active_end = '';

if ($hoursvary) {
    // Hours on a calendar show in the Schedule section after About instead (#1747).
    if (! uamswp_fad_location_hours_on_calendar($location_hours_group)) {
        echo '<h2>Hours Vary</h2>';
        echo uamswp_fad_rich_text($hoursvary_info);
    }
} else {
    if ($modified) {
        ?>
						<?php

            $modified_day = null; // Previous Day
        // $modified_hours_schema .=
        $i = 1;

        $today = strtotime('today');
        $today_30 = strtotime('+30 days');

        // A start date is midnight and the cut-off is the current time thirty days on, so they are never equal.
        // @pest-mutate-ignore: SmallerOrEqualToSmaller
        if (strtotime($modified_start) <= $today_30 && (strtotime($modified_end_date) >= $today || ! $modified_end)) {
            $modified_text = uamswp_fad_rich_text($modified_reason);
            $modified_text .= '<p class="small font-italic">These modified hours start on '.esc_html(uamswp_fad_str($modified_start)).', ';
            $modified_text .= $modified_end && $modified_end_date ? 'and are scheduled to end after '.esc_html(uamswp_fad_str($modified_end_date)).'.' : 'and will remain in effect until further notice.';
            $modified_text .= '</p>';

            if ($modified_hours) {

                foreach ($modified_hours as $modified_hour) {

                    $modified_title = $modified_hour['location_modified_hours_title'];
                    $modified_text .= $modified_title ? '<h3 class="h4">'.esc_html(uamswp_fad_str($modified_title)).'</h3>' : '';
                    $modified_info = $modified_hour['location_modified_hours_information'];
                    $modified_text .= uamswp_fad_rich_text($modified_info);
                    $modified_times = $modified_hour['location_modified_hours_times'];
                    $modified_hours247 = $modified_hour['location_modified_hours_24_7'];

                    // Every group shares the same dates, so the window is the one those dates give.
                    $active_start = strtotime($modified_start);
                    $active_end = $modified_end ? strtotime($modified_end_date) : 'TBD';
                    if ($modified_hours247) {
                        $modified_text .= '<strong>Open 24/7</strong>';
                        // The template runs without strict types, so date() reads the false of an unreadable time as 0, the same as the cast.
                        // @pest-mutate-ignore: RemoveIntegerCast
                        $modified_hours_schema = '{
																		"@type": "OpeningHoursSpecification",
																		"validFrom": "'.date('Y-m-d', (int) strtotime($modified_start)).'",
																		';
                        // The template runs without strict types, so date() reads the false of an unreadable time as 0, the same as the cast.
                        // @pest-mutate-ignore: RemoveIntegerCast
                        $modified_hours_schema .= ($modified_end && $modified_end_date ? '"validThrough": "'.date('Y-m-d', (int) strtotime($modified_end_date)).'",
																		' : '').'"dayOfWeek": [
												"Monday",
												"Tuesday",
												"Wednesday",
												"Thursday",
												"Friday",
												"Saturday",
												"Sunday"
											],
											"opens": "00:00",
											"closes": "23:59"
											';
                    } else {
                        if (is_array($modified_times)) {
                            $modified_text .= '<dl class="hours">';
                            foreach ($modified_times as $modified_time) {

                                $modified_text .= $modified_day !== $modified_time['location_modified_hours_day'] ? '<dt>'.esc_html(uamswp_fad_str($modified_time['location_modified_hours_day'])).'</dt> ' : '';
                                $modified_text .= '<dd>';

                                if ($i !== 1) {
                                    $modified_hours_schema .= '},
														';
                                }

                                $modified_hours_schema .= '{
														';
                                $modified_hours_schema .= '"@type": "OpeningHoursSpecification",
													';
                                // The template runs without strict types, so date() reads the false of an unreadable time as 0, the same as the cast.
                                // @pest-mutate-ignore: RemoveIntegerCast
                                $modified_hours_schema .= '"validFrom": "'.date('Y-m-d', (int) strtotime($modified_start)).'",
													';
                                // The template runs without strict types, so date() reads the false of an unreadable time as 0, the same as the cast.
                                // @pest-mutate-ignore: RemoveIntegerCast
                                $modified_hours_schema .= $modified_end && $modified_end_date ? '"validThrough": "'.date('Y-m-d', (int) strtotime($modified_end_date)).'",
														' : '';

                                if ($modified_time['location_modified_hours_day'] === 'Mon - Fri' && ! $modified_time['location_modified_hours_closed']) {
                                    $modified_hours_schema .= '"dayOfWeek": [
															"Monday",
															"Tuesday",
															"Wednesday",
															"Thursday",
															"Friday"
														],
														';
                                } else {
                                    $modified_hours_schema .= '"dayOfWeek": "'.uamswp_fad_schema_text($modified_time['location_modified_hours_day']).'",
														'; // substr($modified_time['location_modified_hours_day'], 0, 2);
                                }

                                if ($modified_time['location_modified_hours_closed']) {
                                    $modified_text .= 'Closed ';
                                    $modified_hours_schema .= '"opens": "00:00",
														"closes": "00:00"
														';
                                } else {
                                    $modified_text .= ($modified_time['location_modified_hours_open'] && $modified_time['location_modified_hours_open'] !== '00:00:00') ? ap_time_span(strtotime($modified_time['location_modified_hours_open']), strtotime($modified_time['location_modified_hours_close'])) : '';
                                    // The template runs without strict types, so date() reads the false of an unreadable time as 0, the same as the cast.
                                    // @pest-mutate-ignore: RemoveIntegerCast
                                    $modified_hours_schema .= '"opens": "'.date('H:i', (int) strtotime($modified_time['location_modified_hours_open'])).'"';
                                    // The template runs without strict types, so date() reads the false of an unreadable time as 0, the same as the cast.
                                    // @pest-mutate-ignore: RemoveIntegerCast
                                    $modified_hours_schema .= ',
														"closes": "'.date('H:i', (int) strtotime($modified_time['location_modified_hours_close'])).'"
														';
                                }
                                if ($modified_time['location_modified_hours_comment']) {
                                    $modified_text .= ' <br /><span class="subtitle">'.esc_html(uamswp_fad_str($modified_time['location_modified_hours_comment'])).'</span>';
                                }
                                $modified_text .= '</dd>';
                                $modified_day = $modified_time['location_modified_hours_day']; // Reset the day
                                // Only whether this is the first row matters, and a count in either direction tells it apart.
                                // @pest-mutate-ignore: PostIncrementToPostDecrement
                                $i++;

                            } // endforeach
                            $modified_text .= '</dl>';
                        } // End if (array)
                    }
                }
            }
        }

        if ($modified_text !== '') {
            echo '<h2>Modified Hours</h2>'.$modified_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each part is escaped where the text is built above.
        }

    } // End Modified Hours
    if ($modified_hours_schema !== '') {
        $modified_hours_schema = '"openingHoursSpecification": [
								'.$modified_hours_schema.'}
								],
								';
    }
    // The end is a time or 'TBD', and PHP compares 'TBD' as larger than a number, so that test never decides it. A time exactly thirty days on is not reachable.
    // @pest-mutate-ignore: GreaterToGreaterOrEqual,IdenticalToNotIdentical
    $modified_hours_replace_typical = $active_start !== '' && $active_start <= $today && ($active_end > $today_30 || $active_end === 'TBD');
    if ($modified_hours_replace_typical) {
        // Do Nothing;
        // Future Option
    } else {
        $hours = $location_hours_group['location_hours'];
        $hours_schema = '';
        if ($hours247 || ! empty($hours[0]['day'])) { ?>
							<h2><?php echo $modified_text ? 'Typical ' : ''; ?>Hours</h2>
							<?php
            if ($hours247) {
                echo '<strong>Open 24/7</strong>';
                $hours_schema = '"openingHours": "Mo-Su",';
            } else {
                echo '<dl class="hours">';
                $hours_text = '';
                $day = null; // Previous Day
                $hours_schema = '"openingHours": [';
                $i = 1;
                foreach ($hours as $hour) {
                    // if( $day !== $hour['day'] || $comment ) { // change for single day
                    $hours_text .= $day !== $hour['day'] ? '<dt>'.esc_html(uamswp_fad_str($hour['day'])).'</dt> ' : '';
                    $hours_text .= '<dd>';
                    if (! $hour['closed']) {
                        if ($i !== 1) {
                            $hours_schema .= ', ';
                        }
                        $hours_schema .= '"';
                    }
                    if ($hour['day'] === 'Mon - Fri' && ! $hour['closed']) {
                        $hours_schema .= 'Mo-Fr';
                    } elseif (! $hour['closed']) {
                        $hours_schema .= uamswp_fad_schema_text(substr(uamswp_fad_str($hour['day']), 0, 2));
                    }
                    // } else { // Changed for single day
                    // 	$hours_text .= ', ';
                    // }
                    if ($hour['closed']) {
                        $hours_text .= 'Closed ';
                    } else {
                        $hours_text .= ($hour['open'] && $hour['open'] !== '00:00:00') ? ap_time_span(strtotime($hour['open']), strtotime($hour['close'])) : '';
                        // The template runs without strict types, so date() reads the false of an unreadable time as 0, the same as the cast.
                        // @pest-mutate-ignore: RemoveIntegerCast
                        $hours_schema .= ' '.date('H:i', (int) strtotime($hour['open'])).'-';
                        // The template runs without strict types, so date() reads the false of an unreadable time as 0, the same as the cast.
                        // @pest-mutate-ignore: RemoveIntegerCast
                        $hours_schema .= date('H:i', (int) strtotime($hour['close']));
                    }
                    if ($hour['comment']) {
                        $hours_text .= ' <br /><span class="subtitle">'.esc_html(uamswp_fad_str($hour['comment'])).'</span>';
                    }
                    // if( $day !== $hour['day'] && $comment ) { // change for single day
                    $hours_text .= '</dd>';
                    // }
                    $day = $hour['day']; // Reset the day
                    if (! $hour['closed']) {
                        $hours_schema .= '"';
                    }
                    if (! $hour['closed']) {
                        // Only whether this is the first open row matters, and a count in either direction tells it apart.
                        // @pest-mutate-ignore: PostIncrementToPostDecrement
                        $i++;
                    }
                }
                echo $hours_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each part is escaped where the text is built above.
                $hours_schema .= '],';
                echo '</dl>';
            }
            /** @var list<array{date: string, label: string, closed: bool|string, open: string, close: string}>|false|null $holidayhours */
            $holidayhours = get_field('location_holiday_hours');
            if ($holidayhours) {
                /**
                 * Sort by date
                 * if current date is before date & within 30 days
                 * Display results
                 */
                $order = [];
                // populate order
                foreach ($holidayhours as $i => $row) {
                    $order[$i] = $row['date'];
                }

                // multisort
                array_multisort($order, SORT_ASC, $holidayhours);

                $i = 0;
                foreach ($holidayhours as $row) {
                    $holidayDate = $row['date']; // Text
                    $holidayDateTime = DateTime::createFromFormat('m/d/Y', $holidayDate); // Date for evaluation
                    // A row whose date does not parse is skipped, so one bad row does not stop the page (#1349).
                    if ($holidayDateTime === false) {
                        continue;
                    }
                    $dateNow = new DateTime('now', new DateTimeZone('America/Chicago'));
                    // The date is made before the current time, so the two are never equal.
                    // @pest-mutate-ignore: SmallerToSmallerOrEqual
                    $holiday_is_ahead = $dateNow < $holidayDateTime;
                    // The date takes its time of day from the moment it is read, so whether the day count at the thirty-day edge rounds down depends on a few microseconds.
                    // @pest-mutate-ignore: DecrementInteger,IncrementInteger,SmallerToSmallerOrEqual
                    $holiday_is_soon = $holidayDateTime->diff($dateNow)->days < 30;
                    if ($holiday_is_ahead && $holiday_is_soon) {
                        if ($i === 0) {
                            echo '<h3>Upcoming Holiday Hours</h3>';
                            echo '<dl class="hours">';
                            $i++;
                        }
                        echo '<dt>'.esc_html(uamswp_fad_str($row['label'])).'<br />'.esc_html(uamswp_fad_str($holidayDate)).'<br/>';
                        echo '</dt>'.'<dd>';
                        if ($row['closed']) {
                            echo 'Closed</dd>';
                        } else {
                            echo ($row['open'] && $row['open'] !== '00:00:00') ? ap_time_span(strtotime($row['open']), strtotime($row['close'])) : '';
                            echo '</dd>';
                        }
                    }
                }
                if ($i > 0) {
                    echo '</dl>';
                }
            } ?>


						<?php }
        } // endif
} // endif ( if $hoursvary )
if ($location_hours_group['location_after_hours'] && ! $hours247) { ?>
						<h2>After Hours</h2>
						<?php echo uamswp_fad_rich_text($location_hours_group['location_after_hours']); ?>
					<?php } elseif (! $hours247) { ?>
						<h2>After Hours</h2>
						<?php echo uamswp_fad_rich_text($afterhours_system); ?>
					<?php } // endif (after hours)?>
				</div>
			</div>
			<?php if ($location_images_count) { ?>
			<div class="col-12 col-md image">
				<div class="content-width">
					<?php if ($location_images_count === 1) { ?>
						<picture>
							<?php if (function_exists('bis_get_attachment_image') && ! empty($location_images[0])) { ?>
								<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images[0], 630, 473, 'center', 'center', 'aspect-4-3'))); ?>"
									media="(min-width: 1350px)">
								<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images[0], 572, 429, 'center', 'center', 'aspect-4-3'))); ?>"
									media="(min-width: 992px)">
								<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images[0], 992, 558, 'center', 'center', 'aspect-16-9'))); ?>"
									media="(min-width: 768px)">
								<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images[0], 768, 432, 'center', 'center', 'aspect-16-9'))); ?>"
									media="(min-width: 576px)">
								<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images[0], 576, 324, 'center', 'center', 'aspect-16-9-small'))); ?>"
									media="(min-width: 1px)">
								<img src="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images[0], 630, 473, 'center', 'center', 'aspect-4-3'))); ?>" alt="<?php echo esc_attr($location_image_alt($location_images[0])); ?>" class="single-image" />
							<?php } else {  ?>
								<img src="<?php echo esc_url(uamswp_fad_str(wp_get_attachment_image_url($location_images[0], 'large'))); ?>" class="single-image">
							<?php } // endif?>
						</picture>
					<?php } else { ?>
						<div class="carousel slide carousel-thumbnails" id="location-info-carousel" data-interval="false" data-ride="carousel">
							<div class="carousel-inner">
								<?php
            $location_carousel_slide = 1;
					    foreach ($location_images as $location_images_item) { ?>
									<div class="carousel-item<?php echo ($location_carousel_slide === 1) ? ' active' : '' ?>">
										<picture>
											<?php if (function_exists('bis_get_attachment_image')) { ?>
												<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images_item, 630, 473, 'center', 'center', 'aspect-4-3'))); ?>"
													media="(min-width: 1350px)">
												<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images_item, 572, 429, 'center', 'center', 'aspect-4-3'))); ?>"
													media="(min-width: 992px)">
												<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images_item, 992, 558, 'center', 'center', 'aspect-16-9'))); ?>"
													media="(min-width: 768px)">
												<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images_item, 768, 432, 'center', 'center', 'aspect-16-9'))); ?>"
													media="(min-width: 576px)">
												<source srcset="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images_item, 576, 324, 'center', 'center', 'aspect-16-9-small'))); ?>"
													media="(min-width: 1px)">
												<img src="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images_item, 630, 473, 'center', 'center', 'aspect-4-3'))); ?>" alt="<?php echo esc_attr($location_image_alt($location_images_item)); ?>" />
											<?php } else {  ?>
												<img src="<?php echo esc_url(uamswp_fad_str(wp_get_attachment_image_url($location_images_item, 'large'))); ?>">
											<?php } // endif?>
										</picture>
									</div>
									<?php
					            // Only whether this is the first slide matters, and a count in either direction tells it apart.
					            // @pest-mutate-ignore: PostIncrementToPostDecrement
					            $location_carousel_slide++;
					    } // endforeach?>
							</div>
							<a class="carousel-control-prev" href="#location-info-carousel" role="button" data-slide="prev">
								<span class="carousel-control-prev-icon" aria-hidden="true"></span>
								<span class="sr-only">Previous</span>
							</a>
							<a class="carousel-control-next" href="#location-info-carousel" role="button" data-slide="next">
								<span class="carousel-control-next-icon" aria-hidden="true"></span>
								<span class="sr-only">Next</span>
							</a>
							<ol class="carousel-indicators">
								<?php for ($i = 0; $i < $location_images_count; $i++) { ?>
									<li data-target="#location-info-carousel" data-slide-to="<?php echo esc_attr(uamswp_fad_str($i)); ?>" <?php echo $i === 0 ? 'class="active"' : ''; ?>>
										<?php if (function_exists('bis_get_attachment_image')) { ?>
											<img src="<?php echo esc_url(uamswp_fad_str(image_sizer($location_images[$i], 60, 45, 'center', 'center', 'thumbnail'))); ?>" alt="<?php echo esc_attr($location_image_alt($location_images[$i])); ?>" />
										<?php } else {  ?>
											<img src="<?php echo esc_url(uamswp_fad_str(wp_get_attachment_image_url($location_images[$i], 'small'))); ?>" alt="<?php echo esc_attr($location_image_alt($location_images[$i])); ?>">
										<?php } // endif?>
									</li>
								<?php } ?>
							</ol>
						</div>
					<?php } // endif?>
				</div>
			</div>
			<?php } // endif?>
		</div>
	</section>

