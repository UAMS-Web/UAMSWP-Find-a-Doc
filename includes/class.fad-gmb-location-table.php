<?php

declare(strict_types=1);

// The Google Business Profile location table. Split from class.fad-gmb-settings-page.php; each function is moved unchanged.

/**
 * Build the Google Business Profile location table: the header row and one row per listing.
 *
 * Shared by the CSV export and the Business Profile sync so both write identical values.
 *
 * @param  int[]  $post_ids  Limit to these location post IDs. Empty for every published location.
 * @return array{head: array<int, mixed>, body: array<int, array<int, mixed>>} The header row and the data rows, keyed by column number.
 */
function uamswp_fad_gmb_location_table($post_ids = []): array
{
    $table_head = [];
    $table_body = [];
    // Set per location, and carried from one location to the next when one has no building.
    // Read only after a location with a building sets them, so these values are never read.
    // @pest-mutate-ignore: EmptyStringToNotEmpty
    $building_slug = '';
    // @pest-mutate-ignore: EmptyStringToNotEmpty
    $building_name = '';

    ob_start();
    // Custom WP_Query args
    $args = [
        'post_type' => 'location',
        'post_status' => 'publish',
        'posts_per_page' => '-1', // Set for all
        'orderby' => 'title',
        'order' => 'ASC',
    ];

    // Limit to specific posts when asked (the sync builds one post at a time)
    if ($post_ids) {
        $args['post__in'] = array_map(absint(...), (array) $post_ids);
    }

    $query = new WP_Query($args);

    if ($query->have_posts()) {
        $table_head[0] = 'Store code';
        $table_head[1] = 'Business name';
        $table_head[2] = 'Address line 1';
        $table_head[3] = 'Address line 2';
        $table_head[4] = 'Address line 3';
        $table_head[5] = 'Address line 4';
        $table_head[6] = 'Address line 5';
        // $table_head[7]    =  'Sub-locality'; // Intentionally left blank
        $table_head[7] = 'Locality';
        $table_head[8] = 'Administrative area';
        $table_head[9] = 'Country / Region';
        $table_head[10] = 'Postal code';
        $table_head[11] = 'Latitude';
        $table_head[12] = 'Longitude';
        $table_head[13] = 'Primary phone';
        // $table_head[15]   =  'Additional phones'; // Intentionally left blank
        $table_head[14] = 'Website';
        $table_head[15] = 'Primary category';
        $table_head[16] = 'Additional categories';
        // $table_head[19]   =  'Sunday hours'; // Intentionally left blank
        // $table_head[20]   =  'Monday hours'; // Intentionally left blank
        // $table_head[21]   =  'Tuesday hours'; // Intentionally left blank
        // $table_head[22]   =  'Wednesday hours'; // Intentionally left blank
        // $table_head[23]   =  'Thursday hours'; // Intentionally left blank
        // $table_head[24]   =  'Friday hours'; // Intentionally left blank
        // $table_head[25]   =  'Saturday hours'; // Intentionally left blank
        // $table_head[26]   =  'Special hours'; // Intentionally left blank
        $table_head[17] = 'From the business';
        // $table_head[28]   =  'Opening date'; // Intentionally left blank
        $table_head[18] = 'Logo photo';
        $table_head[19] = 'Cover photo';
        $table_head[20] = 'Other photos';
        $table_head[21] = 'Labels';
        // $table_head[33]   =  'AdWords location extensions phone'; // Intentionally left blank
        // $table_head[]   =  'Accessibility: Assisted listening devices (has_assisted_listening_devices)';
        // $table_head[]   =  'Accessibility: Assistive hearing loop (has_hearing_loop)';
        // $table_head[]   =  'Accessibility: Passenger loading area (has_passenger_loading_area)';
        $table_head[23] = 'Accessibility: Wheelchair accessible entrance (has_wheelchair_accessible_entrance)';
        // $table_head[]   =  'Accessibility: Wheelchair accessible parking lot (has_wheelchair_accessible_parking)';
        $table_head[24] = 'Accessibility: Wheelchair accessible restroom (has_wheelchair_accessible_restroom)';
        // $table_head[]   =  'Accessibility: Wheelchair accessible seating (has_wheelchair_accessible_seating)';
        // $table_head[]   =  'Accessibility: Wheelchair rental (wheelchair_rental_offerings): Motorized (motorized_wheelchairs)';
        // $table_head[]   =  'Accessibility: Wheelchair rental (wheelchair_rental_offerings): Non-motorized (non_motorized_wheelchairs)';
        // $table_head[]   =  'Activities: Accepting food donations (accepts_non_monetary_donations)';
        // $table_head[]   =  'Activities: Accepting monetary donations (accepts_monetary_donations)';
        // $table_head[]   =  'Activities: Accepting new volunteers (accepts_new_volunteers)';
        // $table_head[]   =  'Activities: Bicycle rental (has_bicycles_for_rent)';
        // $table_head[]   =  'Amenities: Air conditioning (has_air_conditioning)
        // $table_head[]   =  'Amenities: Airport shuttle (has_airport_shuttle)';
        // $table_head[]   =  'Amenities: All-inclusive (has_all_inclusive)';
        // $table_head[]   =  'Amenities: Baggage storage (has_baggage_storage)';
        // $table_head[]   =  'Amenities: Bar onsite (has_bar_onsite)';
        // $table_head[]   =  'Amenities: Beach access (has_beach_access)';
        // $table_head[]   =  'Amenities: Business center (has_business_center)';
        // $table_head[]   =  'Amenities: Cellular service (has_cellular_service)';
        // $table_head[]   =  'Amenities: Child care (has_child_care)';
        // $table_head[]   =  'Amenities: Concierge (has_concierge)';
        // $table_head[]   =  'Amenities: Convenience store (has_onsite_convenience_store)';
        // $table_head[]   =  'Amenities: Currency exchange (has_currency_exchange)';
        // $table_head[]   =  'Amenities: Dogs allowed (welcomes_dogs)';
        // $table_head[]   =  'Amenities: Fitness center (has_fitness_center)';
        // $table_head[]   =  'Amenities: Free breakfast (has_free_breakfast)';
        // $table_head[]   =  'Amenities: Gender-neutral restroom (has_restroom_unisex)';
        // $table_head[]   =  'Amenities: Golf course (has_golf_course)';
        // $table_head[]   =  'Amenities: Good for kids (welcomes_children)';
        // $table_head[]   =  'Amenities: High chairs (has_high_chairs)';
        // $table_head[]   =  'Amenities: Hot tub (has_hot_tub)';
        // $table_head[]   =  'Amenities: Laundry service (has_laundry_service)';
        // $table_head[]   =  'Amenities: Mechanic (has_mechanic)';
        // $table_head[]   =  'Amenities: Parking (parking_offerings): Free (free_parking)';
        // $table_head[]   =  'Amenities: Parking (parking_offerings): Paid (paid_parking)';
        // $table_head[]   =  'Amenities: Pets welcome (welcomes_pets)';
        // $table_head[]   =  'Amenities: Picnic tables (has_picnic_tables)';
        // $table_head[]   =  'Amenities: Public restroom (has_restroom_public)';
        // $table_head[]   =  'Amenities: Restaurant (has_restaurant)';
        $table_head[25] = 'Amenities: Restroom (has_restroom)';
        // $table_head[]   =  'Amenities: Room service (has_room_service)';
        // $table_head[]   =  'Amenities: Sauna (has_sauna)';
        // $table_head[]   =  'Amenities: Slides (has_playground_slides)';
        // $table_head[]   =  'Amenities: Smoke-free place (is_smoke_free_property)';
        // $table_head[]   =  'Amenities: Spa (has_spa)';
        // $table_head[]   =  'Amenities: Stadium seating (has_stadium_seating)';
        // $table_head[]   =  'Amenities: Swimming pool (swimming_pool_offerings): Indoor (indoor_pool)';
        // $table_head[]   =  'Amenities: Swimming pool (swimming_pool_offerings): Outdoor (outdoor_pool)';
        // $table_head[]   =  'Amenities: Swings (has_playground_swings)';
        // $table_head[]   =  'Crowd: Family-friendly (welcomes_families)';
        // $table_head[]   =  'Crowd: LGBTQ+ friendly (welcomes_lgbtq)';
        // $table_head[]   =  'Crowd: Transgender safespace (is_transgender_safespace)';
        // $table_head[]   =  'Deities Represented: Brahma (has_deity_brahma_represented)';
        // $table_head[]   =  'Deities Represented: Durga (has_deity_durga_represented)';
        // $table_head[]   =  'Deities Represented: Hanuman (has_deity_hanuman_represented)';
        // $table_head[]   =  'Deities Represented: Krishna (has_deity_krishna_represented)';
        // $table_head[]   =  'Deities Represented: Lakshmi (has_deity_lakshmi_represented)';
        // $table_head[]   =  'Deities Represented: Mahavira (has_deity_mahavira_represented)';
        // $table_head[]   =  'Deities Represented: Neminatha (has_deity_neminatha_represented)';
        // $table_head[]   =  'Deities Represented: Parshvanatha (has_deity_parshvanatha_represented)';
        // $table_head[]   =  'Deities Represented: Rama (has_deity_rama_represented)';
        // $table_head[]   =  'Deities Represented: Rishabhanatha (has_deity_rishabhanatha_represented)';
        // $table_head[]   =  'Deities Represented: Sai Baba (has_deity_sai_baba_represented)';
        // $table_head[]   =  'Deities Represented: Shiva (has_deity_shiva_represented)';
        // $table_head[]   =  'Deities Represented: Vishnu (has_deity_vishnu_represented)';
        // $table_head[]   =  'Dining options: Breakfast (serves_breakfast)';
        // $table_head[]   =  'Dining options: Brunch (serves_brunch)';
        // $table_head[]   =  'Dining options: Catering (has_catering)';
        // $table_head[]   =  'Dining options: Counter service (has_counter_service)';
        // $table_head[]   =  'Dining options: Dessert (serves_dessert)';
        // $table_head[]   =  'Dining options: Dinner (serves_dinner)';
        // $table_head[]   =  'Dining options: Lunch (serves_lunch)';
        // $table_head[]   =  'Dining options: Outside food allowed (allows_outside_food)';
        // $table_head[]   =  'Dining options: Pay ahead (has_order_and_pay_ahead)';
        // $table_head[]   =  'Dining options: Seating (has_seating)';
        // $table_head[]   =  'Emergency help: Accepts donations (accepts_donations_during_crisis)';
        // $table_head[]   =  'Emergency help: Employs refugees (offers_employment_during_crisis)';
        // $table_head[]   =  'Emergency help: Needs volunteers (needs_volunteers_during_crisis)';
        // $table_head[]   =  'Emergency help: Offers accommodation for refugees (offers_refuge_during_crisis)';
        // $table_head[]   =  'Emergency help: Offers free legal help (offers_free_legal_help_during_crisis)';
        // $table_head[]   =  'Emergency help: Offers free products or services (offers_free_products_services_during_crisis)';
        // $table_head[]   =  'Emergency help: Offers transportation of goods or people (offers_transportation_during_crisis)';
        // $table_head[]   =  'Exams: CAT (offers_cat_exam_prep)';
        // $table_head[]   =  'Exams: CBSE Board (offers_cbse_board_exam_prep)';
        // $table_head[]   =  'Exams: CTET (offers_ctet_exam_prep)';
        // $table_head[]   =  'Exams: Civil Services (offers_civil_services_exam_prep)';
        // $table_head[]   =  'Exams: GATE (offers_gate_exam_prep)';
        // $table_head[]   =  'Exams: IBPS Clerk (offers_ibps_clerk_exam_prep)';
        // $table_head[]   =  'Exams: IBPS RBB (offers_ibps_rrb_exam_prep)';
        // $table_head[]   =  'Exams: ICSE Board (offers_icse_board_exam_prep)';
        // $table_head[]   =  'Exams: JEE (offers_jee_exam_prep)';
        // $table_head[]   =  'Exams: JNVST (offers_jnvst_exam_prep)';
        // $table_head[]   =  'Exams: LIC AAO (offers_lic_aao_exam_prep)';
        // $table_head[]   =  'Exams: NEET (offers_neet_exam_prep)';
        // $table_head[]   =  'Exams: SBI Clerk (offers_sbi_clerk_exam_prep)';
        // $table_head[]   =  'Exams: SSC CGL (offers_ssc_cgl_exam_prep)';
        // $table_head[]   =  'Exams: SSC Government (offers_ssc_government_exam_prep)';
        // $table_head[]   =  'Exams: UGC Net (offers_ugc_net_exam_prep)';
        // $table_head[]   =  'Exams: UPSC Government (offers_upsc_government_exam_prep)';
        // $table_head[]   =  'From the business: Identifies as Asian-owned (is_owned_by_asian)';
        // $table_head[]   =  'From the business: Identifies as Black-owned (is_black_owned)'; // Intentionally left blank
        // $table_head[]   =  'From the business: Identifies as LGBTQ+ owned (is_owned_by_lgbtq)';
        // $table_head[]   =  'From the business: Identifies as Latino-owned (is_owned_by_latinx)';
        // $table_head[]   =  'From the business: Identifies as veteran-led (is_owned_by_veterans)'; // Intentionally left blank
        // $table_head[]   =  'From the business: Identifies as women-led (is_owned_by_women)'; // Intentionally left blank
        // $table_head[]   =  'Getting here: 24-hour transit available (has_transit_24_hours)';
        // $table_head[]   =  'Highlights: 3D movies (has_movies_3D)';
        // $table_head[]   =  'Highlights: Active military discounts (has_discounts_for_active_military)';
        // $table_head[]   =  'Highlights: All you can drink (has_all_you_can_drink)';
        // $table_head[]   =  'Highlights: Bar games (has_bar_games)';
        // $table_head[]   =  'Highlights: COVID-19 testing center (is_covid_19_bool_1)';
        // $table_head[]   =  'Highlights: Cabaret (has_cabaret)';
        // $table_head[]   =  'Highlights: Fireplace (has_fireplace)';
        // $table_head[]   =  'Highlights: Karaoke (has_karaoke_nights)';
        // $table_head[]   =  'Highlights: Live music (has_live_music)';
        // $table_head[]   =  'Highlights: Live performances (has_live_performances)';
        // $table_head[]   =  'Highlights: Play area (has_area_play)';
        // $table_head[]   =  'Highlights: Rooftop seating (has_seating_rooftop)';
        // $table_head[]   =  'Highlights: Serves local specialty (local_specialty)';
        // $table_head[]   =  'Highlights: Showing the World Cup (offers_fifa_world_cup_broadcast)';
        // $table_head[]   =  'Highlights: Sports (suitable_for_watching_sports)';
        // $table_head[]   =  'Highlights: Trivia night (has_trivia_night)';
        // $table_head[]   =  'Lodging options: Family rooms (has_family_rooms)';
        // $table_head[]   =  'Offerings: Alcohol (serves_alcohol)';
        // $table_head[]   =  'Offerings: All you can eat (has_all_you_can_eat_always)';
        // $table_head[]   =  'Offerings: Assembly service (has_service_assembly)';
        // $table_head[]   =  'Offerings: Beer (serves_beer)';
        // $table_head[]   =  'Offerings: Bike storage (has_secure_bicycle_storage)';
        // $table_head[]   =  'Offerings: Braille menu (has_braille_menu)';
        // $table_head[]   =  'Offerings: Buys used goods (buys_goods_used)';
        // $table_head[]   =  'Offerings: Car rental (has_car_rental)';
        // $table_head[]   =  'Offerings: Car wash (has_car_wash)';
        // $table_head[]   =  'Offerings: Cash advance (has_cash_advance)';
        // $table_head[]   =  'Offerings: Check cashing (has_check_cashing)';
        // $table_head[]   =  'Offerings: Cocktails (serves_cocktails)';
        // $table_head[]   =  'Offerings: Coffee (serves_coffee)';
        // $table_head[]   =  'Offerings: Comfort food (serves_comfort_food)';
        // $table_head[]   =  'Offerings: Dancing (has_dancing)';
        // $table_head[]   =  'Offerings: Diesel gas (sells_gas_diesel)';
        // $table_head[]   =  'Offerings: Drive-through (has_drive_through_covid_19_testing)';
        // $table_head[]   =  'Offerings: Ethanol-free gas (sells_gas_ethanol_free)';
        // $table_head[]   =  'Offerings: Food (serves_food)';
        // $table_head[]   =  'Offerings: Food at bar (serves_food_at_bar)';
        // $table_head[]   =  'Offerings: Free air (has_free_air)';
        // $table_head[]   =  'Offerings: Free water refills (has_free_water_refills)';
        // $table_head[]   =  'Offerings: Full service gas (has_full_service_gas)';
        // $table_head[]   =  'Offerings: Grilling (allows_grilling)';
        // $table_head[]   =  'Offerings: Halal food (serves_halal_food)';
        // $table_head[]   =  'Offerings: Happy hour drinks (serves_happy_hour_drinks)';
        // $table_head[]   =  'Offerings: Happy hour food (serves_happy_hour_food)';
        // $table_head[]   =  'Offerings: Hard liquor (serves_liquor)';
        // $table_head[]   =  'Offerings: Kids' menu (has_childrens_menu)';
        // $table_head[]   =  'Offerings: Kids' shoes (sells_shoes_for_children)';
        // $table_head[]   =  'Offerings: Kids' tours (has_tours_for_children)';
        // $table_head[]   =  'Offerings: Kids' toys (sells_toys_for_children)';
        // $table_head[]   =  'Offerings: Late-night food (serves_late_night_food)';
        // $table_head[]   =  'Offerings: Matinees (has_matinees)';
        // $table_head[]   =  'Offerings: Men's clothing (sells_clothing_for_men)';
        // $table_head[]   =  'Offerings: Men's shoes (sells_shoes_for_men)';
        // $table_head[]   =  'Offerings: Oil change (has_oil_change)';
        // $table_head[]   =  'Offerings: Organic dishes (serves_organic)';
        // $table_head[]   =  'Offerings: Organic products (sells_organic_products)';
        // $table_head[]   =  'Offerings: Passport photos (has_onsite_passport_photos)';
        // $table_head[]   =  'Offerings: Prepared foods (sells_food_prepared)';
        // $table_head[]   =  'Offerings: Repair services (has_service_repair)';
        // $table_head[]   =  'Offerings: Salad bar (has_salad_bar)';
        // $table_head[]   =  'Offerings: Service guarantee (has_service_guarantee)';
        // $table_head[]   =  'Offerings: Sing-along screenings (has_sing_alongs)';
        // $table_head[]   =  'Offerings: Small plates (serves_small_plates)';
        // $table_head[]   =  'Offerings: Tent camping (allows_camping_tent)';
        // $table_head[]   =  'Offerings: Used goods (sells_goods_used)';
        // $table_head[]   =  'Offerings: Vegan options (serves_vegan)';
        // $table_head[]   =  'Offerings: Vegetarian options (serves_vegetarian)';
        // $table_head[]   =  'Offerings: Wine (serves_wine)';
        // $table_head[]   =  'Offerings: Women's clothing (sells_clothing_for_women)';
        // $table_head[]   =  'Offerings: Women's shoes (sells_shoes_for_women)';
        // $table_head[]   =  'Payments: Cash-only (requires_cash_only)';
        // $table_head[]   =  'Payments: Checks (pay_check)';
        // $table_head[]   =  'Payments: Cheque Apetiz (accepts_cheque_apetiz_meal_voucher)';
        // $table_head[]   =  'Payments: Credit cards (pay_credit_card)';
        // $table_head[]   =  'Payments: Credit cards (pay_credit_card_types_accepted): American Express (american_express)';
        // $table_head[]   =  'Payments: Credit cards (pay_credit_card_types_accepted): China Union Pay (china_union_pay)';
        // $table_head[]   =  'Payments: Credit cards (pay_credit_card_types_accepted): Diners Club (diners_club)';
        // $table_head[]   =  'Payments: Credit cards (pay_credit_card_types_accepted): Discover (discover)';
        // $table_head[]   =  'Payments: Credit cards (pay_credit_card_types_accepted): JCB (jcb)';
        // $table_head[]   =  'Payments: Credit cards (pay_credit_card_types_accepted): MasterCard (mastercard)';
        // $table_head[]   =  'Payments: Credit cards (pay_credit_card_types_accepted): VISA (visa)';
        // $table_head[]   =  'Payments: Debit cards (pay_debit_card)';
        // $table_head[]   =  'Payments: Google Pay (pay_mobile_tez)';
        // $table_head[]   =  'Payments: Meal coupons (accepts_meal_coupons)';
        // $table_head[]   =  'Payments: NFC mobile payments (pay_mobile_nfc)';
        // $table_head[]   =  'Payments: Ticket Restaurant (accepts_ticket_restaurant_meal_voucher)';
        // $table_head[]   =  'Payments: VR (accepts_vr_meal_voucher)';
        // $table_head[]   =  'Planning: Accepts new patients (accepts_new_patients)';
        // $table_head[]   =  'Planning: Accepts reservations (accepts_reservations)';
        $table_head[26] = 'Planning: Appointment required (requires_appointments)';
        // $table_head[]   =  'Planning: Appointment required for Covid Test (is_appointment_required_covid_19_testing)';
        // $table_head[]   =  'Planning: Eligibility requirement (requires_eligibility_verification)';
        // $table_head[]   =  'Planning: Membership required (requires_membership)';
        // $table_head[]   =  'Planning: Referral required (is_prescription_required_covid_19_testing)';
        // $table_head[]   =  'Planning: Reservations required (requires_reservations)';
        // $table_head[]   =  'Planning: Tests limited to certain patients (has_covid_19_testing_patient_restrictions)';
        // $table_head[]   =  'Popular for: Good for working on laptop (suitable_for_working_on_laptop)';
        // $table_head[]   =  'Recycling: Batteries (has_recycling_batteries)';
        // $table_head[]   =  'Recycling: Clothing (has_recycling_clothing)';
        // $table_head[]   =  'Recycling: Electronics (has_recycling_electronics)';
        // $table_head[]   =  'Recycling: Glass bottles (has_recycling_glass_bottles)';
        // $table_head[]   =  'Recycling: Hazardous household materials (has_recycling_household_hazardous_waste)';
        // $table_head[]   =  'Recycling: Ink cartridges (has_recycling_ink_cartridges)';
        // $table_head[]   =  'Recycling: Light bulbs (has_recycling_light_bulbs)';
        // $table_head[]   =  'Recycling: Metal cans (has_recycling_metal_cans)';
        // $table_head[]   =  'Recycling: Plastic bags (has_recycling_plastic_bags)';
        // $table_head[]   =  'Recycling: Plastic bottles (has_recycling_plastic_bottles)';
        // $table_head[]   =  'Recycling: Plastic foam (has_recycling_plastic_foam)';
        // $table_head[]   =  'Service options: Curbside pickup (has_curbside_pickup)';
        // $table_head[]   =  'Service options: Delivery (has_delivery)';
        // $table_head[]   =  'Service options: Dine-in (serves_dine_in)';
        // $table_head[]   =  'Service options: Drive-through (has_drive_through)';
        // $table_head[]   =  'Service options: Grocery pickup (has_grocery_pickup)';
        // $table_head[]   =  'Service options: In-store pickup (has_in_store_pickup)';
        // $table_head[]   =  'Service options: In-store shopping (has_in_store_shopping)';
        $table_head[52] = 'Service options: Has online care (has_video_visits)';
        // $table_head[]   =  'Service options: Language assistance (languages_spoken): American Sign Language (american_sign_language_used)';
        // $table_head[]   =  'Service options: Language assistance (languages_spoken): Arabic (arabic_spoken)';
        // $table_head[]   =  'Service options: Language assistance (languages_spoken): Cantonese (cantonese_spoken)';
        // $table_head[]   =  'Service options: Language assistance (languages_spoken): Filipino (filipino_spoken)';
        // $table_head[]   =  'Service options: Language assistance (languages_spoken): French (french_spoken)';
        // $table_head[]   =  'Service options: Language assistance (languages_spoken): German (german_spoken)';
        // $table_head[]   =  'Service options: Language assistance (languages_spoken): Haitian Creole (haitian_creole_spoken)';
        // $table_head[]   =  'Service options: Language assistance (languages_spoken): Hindi (hindi_spoken)';
        // $table_head[]   =  'Service options: Language assistance (languages_spoken): Italian (italian_spoken)';
        // $table_head[]   =  'Service options: Language assistance (languages_spoken): Korean (korean_spoken)';
        // $table_head[]   =  'Service options: Language assistance (languages_spoken): Mandarin (mandarin_spoken)';
        // $table_head[]   =  'Service options: Language assistance (languages_spoken): Portuguese (portuguese_spoken)';
        // $table_head[]   =  'Service options: Language assistance (languages_spoken): Russian (russian_spoken)';
        // $table_head[]   =  'Service options: Language assistance (languages_spoken): Spanish (spanish_spoken)';
        // $table_head[]   =  'Service options: Language assistance (languages_spoken): Vietnamese (vietnamese_spoken)';
        // $table_head[]   =  'Service options: Meal service (has_meal_service)';
        // $table_head[]   =  'Service options: No-contact delivery (has_no_contact_delivery)';
        // $table_head[]   =  'Service options: Online appointments (offers_online_appointments)';
        // $table_head[]   =  'Service options: Online classes (offers_online_classes)';
        // $table_head[]   =  'Service options: Online estimates (offers_online_estimates)';
        // $table_head[]   =  'Service options: Onsite services (has_onsite_services)';
        // $table_head[]   =  'Service options: Outdoor seating (has_seating_outdoors)';
        // $table_head[]   =  'Service options: Outdoor services (has_outdoor_services)';
        // $table_head[]   =  'Service options: Same-day delivery (has_delivery_same_day)';
        // $table_head[]   =  'Service options: Takeout (has_takeout)';
        // $table_head[]   =  'Place page URLs: Appointment links (url_appointment)';
        // $table_head[]   =  'Place page URLs: Inventory search URL (url_inventory_search)';
        // $table_head[]   =  'Place page URLs: Menu link (url_menu)';
        // $table_head[]   =  'Place page URLs: Order ahead links (url_order_ahead)';
        // $table_head[]   =  'Place page URLs: Reservations links (url_reservations)';
        // $table_head[]   =  'Amenities: In-room kitchens (kitchen_in_room)';
        // $table_head[]   =  'Amenities: Wi-Fi (wi_fi)';

        while ($query->have_posts()) {
            $query->the_post();
            // Parent Location
            // get_the_ID() returns the loop post's id; the casts only turn a false outside the loop into 0.
            // @pest-mutate-ignore: RemoveIntegerCast
            $location_post_id = (int) get_the_ID();
            // @pest-mutate-ignore: RemoveIntegerCast
            $location_child_id = (int) get_the_ID();
            /**
             * Which location supplies each address component. A child location
             * may override any one of them, so the address fields below no
             * longer read through the flat swap to $location_post_id, which
             * still carries the parent for store codes, slugs and images.
             */
            $location_source_ids = uamswp_fad_location_source_ids($location_child_id);
            $location_has_parent = get_field('location_parent', $location_post_id);
            $location_parent_id = get_field('location_parent_id', $location_post_id);
            $location_parent_location = ''; // Eliminate PHP errors
            if ($location_has_parent && $location_parent_id) {
                $location_parent_location = get_post(uamswp_fad_int($location_parent_id));
            }

            // Get Post ID for Address & Image fields
            if ($location_parent_location) {
                $location_post_id = $location_parent_location->ID;
            }

            // Get slug
            $store_code = UAMSWP_FAD_GBP_Logic::location_store_code(($location_parent_location ? get_post_field('post_name', $location_post_id).'_' : '').get_post_field('post_name', $location_child_id), uamswp_fad_int($location_child_id));
            $location_slug = ($location_parent_location ? get_post_field('post_name', $location_post_id).'/' : '').get_post_field('post_name', $location_child_id);

            // Create location variables
            $location_title = get_the_title($location_child_id);
            $location_address_1 = get_field('location_address_1', $location_source_ids['street']);
            $location_building = get_field('location_building', $location_source_ids['facility']);
            if ($location_building) {
                $building = get_term(uamswp_fad_int($location_building), 'building');
                // A missing term's slug is never '_none' whatever it defaults to.
                // @pest-mutate-ignore: EmptyStringToNotEmpty
                $building_slug = ($building->slug ?? '');
                $building_name = ($building->name ?? '');
            }

            $location_floor = get_field_object('location_building_floor', $location_source_ids['unit']);
            // Read only when the floor object exists, which sets them, so these values are never read.
            // @pest-mutate-ignore: EmptyStringToNotEmpty
            $location_floor_value = '';
            // @pest-mutate-ignore: EmptyStringToNotEmpty
            $location_floor_label = '';
            if ($location_floor) {
                $location_floor_value = uamswp_fad_arr($location_floor)['value'];
                $location_floor_label = uamswp_fad_str(uamswp_fad_arr(uamswp_fad_arr($location_floor)['choices'])[uamswp_fad_str($location_floor_value)] ?? '');
            }

            $location_suite = get_field('location_suite', $location_source_ids['unit']);

            // Option 1:
            // Address Line 1 = Street address (covered above)
            // Address Line 2+ = Cascading options based on presence of values...
            //   Building Name
            //   Building Floor Number
            //   Suite Number

            // The slug and '_none' are both strings, so a loose and a strict comparison agree. With no floor
            // object the floor value is empty, so passing true for the floor adds no floor line either.
            // @pest-mutate-ignore: NotEqualToNotIdentical,FalseToTrue
            $location_addresses = uamswp_location_address_parts(($location_building && $building_slug != '_none'), uamswp_fad_str($building_name), is_array($location_floor) ? uamswp_fad_assoc($location_floor) : false, $location_floor_value, uamswp_fad_str($location_floor_label), uamswp_fad_str($location_suite));
            $location_address_2 = array_key_exists(0, $location_addresses) ? $location_addresses[0] : '';
            $location_address_3 = array_key_exists(1, $location_addresses) ? $location_addresses[1] : '';
            $location_address_4 = array_key_exists(2, $location_addresses) ? $location_addresses[2] : '';
            $location_address_2_deprecated = get_field('location_address_2', $location_source_ids['street']);
            if (! $location_address_2) {
                $location_address_2 = $location_address_2_deprecated;
            }

            // Option 2:
            // Address Line 1 = Street address (covered above)
            // Address Line 2+ = Cascading options based on presence of values...
            //   Building Name
            //   Top-Level Location Name
            //   Child Location Name

            // $location_addresses = [];
            // if ( $location_building && $building_slug != '_none' ) {
            //     array_push($location_addresses, $building_name);
            // }
            // if ( !$location_has_parent ) {
            //     array_push($location_addresses, $location_title);
            // } else {
            //     array_push($location_addresses, $location_parent_title, $location_title);
            // }
            // $location_address_2 = $location_addresses[0];
            // $location_address_3 = $location_addresses[1];
            // $location_address_4 = $location_addresses[2];
            // $location_address_5 = $location_addresses[3];

            $location_city = get_field('location_city', $location_source_ids['street']);
            $location_state = get_field('location_state', $location_source_ids['street']);
            $location_zip = get_field('location_zip', $location_source_ids['street']);
            $location_phone = get_field('location_phone', $location_child_id);
            $location_hours_group = get_field('location_hours_group', $location_child_id);
            $location_telemed_query = uamswp_fad_arr($location_hours_group)['location_telemed_query'];

            $location_gmb_cats = get_field('location_gmb_cat', $location_child_id);
            $location_gmb_cat_primary_name = 'Medical Clinic';
            $location_gmb_cat_additional_names = '';
            $c = 1;
            if ($location_gmb_cats) {
                foreach (uamswp_fad_arr($location_gmb_cats) as $location_gmb_cat) {
                    $location_gmb_cat_term = get_term(uamswp_fad_int($location_gmb_cat), 'gmb_cat_location');
                    if ($c < 2) {
                        $location_gmb_cat_primary_name = esc_html(uamswp_fad_str(($location_gmb_cat_term->name ?? '')));
                    } elseif ($c === 2) {
                        $location_gmb_cat_additional_names = esc_html(uamswp_fad_str(($location_gmb_cat_term->name ?? '')));
                    } elseif ($c < 11) {
                        $location_gmb_cat_additional_names .= ', '.esc_html(uamswp_fad_str(($location_gmb_cat_term->name ?? '')));
                    }

                    $c++;
                } // endforeach
            }

            $location_gmb_wheelchair_entrance = get_field('has_wheelchair_accessible_entrance', $location_post_id);
            // The button group returns a string, or null when unset, so a loose and a strict comparison agree.
            // @pest-mutate-ignore: EqualToIdentical
            $location_gmb_wheelchair_entrance = ($location_gmb_wheelchair_entrance == 'Not Applicable') ? '[NOT APPLICABLE]' : $location_gmb_wheelchair_entrance;
            $location_gmb_wheelchair_restroom = get_field('has_wheelchair_accessible_restroom', $location_post_id);
            // The button group returns a string, or null when unset, so a loose and a strict comparison agree.
            // @pest-mutate-ignore: EqualToIdentical
            $location_gmb_wheelchair_restroom = ($location_gmb_wheelchair_restroom == 'Not Applicable') ? '[NOT APPLICABLE]' : $location_gmb_wheelchair_restroom;
            $location_gmb_restroom = get_field('has_restroom', $location_post_id);
            // The button group returns a string, or null when unset, so a loose and a strict comparison agree.
            // @pest-mutate-ignore: EqualToIdentical
            $location_gmb_restroom = ($location_gmb_restroom == 'Not Applicable') ? '[NOT APPLICABLE]' : $location_gmb_restroom;
            $location_gmb_appointments = get_field('requires_appointments', $location_post_id);
            // The button group returns a string, or null when unset, so a loose and a strict comparison agree.
            // @pest-mutate-ignore: EqualToIdentical
            $location_gmb_appointments = ($location_gmb_appointments == 'Not Applicable') ? '[NOT APPLICABLE]' : $location_gmb_appointments;
            $location_map = get_field('location_map', $location_source_ids['map']);
            $location_latitude = '';
            $location_longitude = '';
            if ($location_map) {
                $location_latitude = uamswp_fad_arr($location_map)['lat'];
                $location_longitude = uamswp_fad_arr($location_map)['lng'];
            }

            // A child follows its parent's exclusion unless it overrides, and then its own answer decides.
            $location_gmb_override = $location_parent_location && UAMSWP_FAD_GBP_Logic::is_yes(get_field('location_gmb_override_parent', $location_child_id));
            $location_gmb_exclude = get_field('location_gmb_exclude', $location_gmb_override ? $location_child_id : $location_post_id);
            $location_gmb_prefix = get_field('location_gmb_prefix', $location_post_id);

            // Create the table. Each location starts from an empty row, and an excluded one adds none.
            $row = [];
            if (! UAMSWP_FAD_GBP_Logic::is_yes($location_gmb_exclude)) {

                // Start table row

                // Store code
                // Option 1: Provider slug plus numeral
                $row[0] = $store_code;

                // Business name
                $row[1] = ($location_gmb_prefix && uamswp_fad_gbp_location_prefix_for_location($location_post_id) !== '' ? uamswp_fad_gbp_location_prefix_for_location($location_post_id).' - ' : '').html_entity_decode($location_title);

                // Address line 1
                $row[2] = $location_address_1 ? html_entity_decode(uamswp_fad_str($location_address_1)) : '';

                // Address line 2
                $row[3] = ($location_address_2) ? html_entity_decode(uamswp_fad_str($location_address_2)) : '';

                // Address line 3
                $row[4] = $location_address_3 ? html_entity_decode($location_address_3) : '';

                // Address line 4
                $row[5] = $location_address_4 ? html_entity_decode($location_address_4) : '';

                // Address line 5
                // Intentionally left blank: the building, the floor and the suite fill at most three lines
                $row[6] = '';

                // Sub-locality
                // Intentionally left blank
                // $row[7] =  '';

                // Locality
                $row[7] = $location_city ?: '';

                // Administrative area
                $row[8] = $location_state ?: '';

                // Country / Region
                $row[9] = 'US';

                // Postal code
                $row[10] = $location_zip ?: '';

                // Latitude
                $row[11] = $location_latitude ?: '';

                // Longitude
                $row[12] = $location_longitude ?: '';

                // Primary phone
                $row[13] = $location_phone ?: '';

                // Additional phones
                // Intentionally left blank
                // $row[15] =  '';

                // Website
                $row[14] = 'https://uamshealth.com/location/'.$location_slug.'/?utm_source=google&utm_medium=gmb&utm_campaign=clinical&utm_term=location&utm_content=profile&utm_specs='.$store_code;

                // Primary category
                $row[15] = $location_gmb_cat_primary_name;

                // Additional categories
                $row[16] = $location_gmb_cat_additional_names;

                // Sunday hours
                // Intentionally left blank for now
                // Format = 08:00-16:30
                // $row[19] =  '';

                // Monday hours
                // Intentionally left blank for now
                // Format = 08:00-16:30
                // $row[20] =  '';

                // Tuesday hours
                // Intentionally left blank for now
                // Format = 08:00-16:30
                // $row[21] =  '';

                // Wednesday hours
                // Intentionally left blank for now
                // Format = 08:00-16:30
                // $row[22] =  '';

                // Thursday hours
                // Intentionally left blank for now
                // Format = 08:00-16:30
                // $row[23] =  '';

                // Friday hours
                // Intentionally left blank for now
                // Format = 08:00-16:30
                // $row[24] =  '';

                // Saturday hours
                // Intentionally left blank for now
                // Format = 08:00-16:30
                // $row[25] =  '';

                // Special hours
                // Intentionally left blank for now
                // Format = 2021-12-31: 05:00-23:00, 2022-01-01: x
                // $row[26] =  '';

                // From the business
                $descr = get_field('location_about', $location_post_id); // Get the description
                $descr = wp_strip_all_tags(uamswp_fad_str($descr)); // Strip all HTML tags
                $descr = str_replace(["\n", "\r"], ' ', $descr); // The double quotes around the carriage-return and newline codes are important. Using single quotes won't yield the proper result.
                $descr = mb_strimwidth($descr, 0, 747, '...'); // Truncate the string
                $descr_short = get_field('location_short_desc', $location_post_id); // Strip all HTML tags
                $descr_short = wp_strip_all_tags(uamswp_fad_str($descr_short)); // Get the short description
                $descr_short = str_replace(["\n", "\r"], ' ', $descr_short); // The double quotes around the carriage-return and newline codes are important. Using single quotes won't yield the proper result.
                $descr_short = mb_strimwidth($descr_short, 0, 747, '...'); // Truncate the string

                $excerpt = '';
                if ($descr_short) {
                    $excerpt = $descr_short;
                } elseif ($descr) {
                    $excerpt = $descr;
                }

                $row[17] = html_entity_decode($excerpt);

                // Opening date
                // Intentionally left blank
                // $row[28] =  '';

                // Logo photo
                $location_gmb_logo_photo = UAMS_FAD_ROOT_URL.'assets/img/uams-health-1024x1024.png';
                $row[18] = $location_gmb_logo_photo;

                // Cover photo

                // Image values
                $override_parent_photo = get_field('location_image_override_parent', $location_child_id); // Get toggle value of "Override Parent Images?"
                $override_parent_photo_featured = get_field('location_image_override_parent_featured', $location_child_id); // Get toggle value of "Override Parent Featured Image?"
                $override_parent_photo_wayfinding = get_field('location_image_override_parent_wayfinding', $location_child_id); // Get toggle value of "Override Parent Wayfinding Photo?"
                $override_parent_photo_gallery = get_field('location_image_override_parent_gallery', $location_child_id); // Get toggle value of "Override Parent Photo Gallery?"
                // Set image for featured image
                if ($override_parent_photo && $location_parent_location && $override_parent_photo_featured) { // If child location & override is true
                    $featured_image = get_post_thumbnail_id($location_child_id);
                } else { // Use parent/standard image
                    $featured_image = get_post_thumbnail_id($location_post_id);
                }

                // Set image for wayfinding image
                if ($override_parent_photo && $location_parent_location && $override_parent_photo_wayfinding) {
                    $wayfinding_photo = get_field('location_wayfinding_photo', $location_child_id);
                } else { // Use parent/standard image
                    $wayfinding_photo = get_field('location_wayfinding_photo', $location_post_id);
                }

                // Set image(s) for gallery image(s)
                if ($override_parent_photo && $location_parent_location && $override_parent_photo_gallery) {
                    $photo_gallery = get_field('location_photo_gallery', $location_child_id);
                } else { // Use parent/standard image(s)
                    $photo_gallery = get_field('location_photo_gallery', $location_post_id);
                }

                $location_images = []; // Create empty array for location images
                if ($featured_image) {
                    // If featured image exists...
                    $location_images[] = $featured_image; // add it to the array for location images
                }

                if ($wayfinding_photo) {
                    // If featured image exists...
                    $location_images[] = $wayfinding_photo; // add it to the array for location images
                }

                if ($photo_gallery) {
                    // If image gallery values exist...
                    foreach (uamswp_fad_arr($photo_gallery) as $photo_gallery_image) {
                        $location_images[] = $photo_gallery_image; // add them to the array for location images
                    }
                }

                // Attachment ids are ints or numeric strings, which array_unique() and every reader below treat alike.
                // @pest-mutate-ignore: UnwrapArrayMap
                $location_images = array_unique(array_map(uamswp_fad_str(...), $location_images)); // Remove duplicate values from the array for location images
                $location_images_count = count($location_images); // Count how many images are in the array for location images
                // The table is built for every location in one call, so these start empty for each location.
                $location_gmb_cover_photo = '';
                $location_gmb_other_photos = '';
                $p = 1;
                foreach ($location_images as $location_images_item) {
                    if ($p === 1) {
                        if (function_exists('bis_get_attachment_image')) {
                            $location_gmb_cover_photo = image_sizer($location_images_item, 2120, 1192, 'center', 'center', 'aspect-16-9'); // Google Business Profile cover photo minimum size: 480x270; maximum size: 2120x1192
                        } else {
                            $location_gmb_cover_photo = wp_get_attachment_image_url(uamswp_fad_int($location_images_item), 'large');
                        }
                    } else {
                        if (function_exists('bis_get_attachment_image')) {
                            $location_gmb_other_photos .= uamswp_fad_str(image_sizer($location_images_item, 2120, 1192, 'center', 'center', 'aspect-16-9')); // Google Business Profile cover photo minimum size: 480x270; maximum size: 2120x1192
                        } else {
                            $location_gmb_other_photos .= wp_get_attachment_image_url(uamswp_fad_int($location_images_item), 'large');
                        }

                        $location_gmb_other_photos .= $p < $location_images_count ? ',' : '';
                    }

                    $p++;
                }

                // endforeach
                $row[19] = $location_gmb_cover_photo ?: '';

                // Other photos
                $row[20] = $location_gmb_other_photos ?: '';

                // Labels
                $region = (get_term(uamswp_fad_int(get_field('location_region', $location_source_ids['street'])), 'region')->name ?? '');
                $row[21] = $region ?: '';

                // AdWords location extensions phone
                // Intentionally left blank
                // $row[33] =  '';

                // Accessibility: Wheelchair accessible entrance (has_wheelchair_accessible_entrance)
                if (! empty($location_gmb_wheelchair_entrance)) {
                    $row[23] = $location_gmb_wheelchair_entrance;
                } else {
                    $row[23] = 'Yes';
                }

                // Accessibility: Wheelchair accessible restroom (has_wheelchair_accessible_restroom)
                if (! empty($location_gmb_wheelchair_restroom)) {
                    $row[24] = $location_gmb_wheelchair_restroom;
                } else {
                    $row[24] = 'Yes';
                }

                // Amenities: Restroom (has_restroom)
                if (! empty($location_gmb_restroom)) {
                    $row[25] = $location_gmb_restroom;
                } else {
                    $row[25] = 'Yes';
                }

                // Planning: Appointment required (requires_appointments)
                $row[26] = ! empty($location_gmb_appointments) ? $location_gmb_appointments : '';

                // Service options: Has online care (has_video_visits)
                // Value based on the relevant location profile
                $row[52] = $location_telemed_query ? 'Yes' : '';

                $table_body[] = $row;
            } // endif

        }

    }

    wp_reset_postdata();
    ob_end_clean();

    return ['head' => $table_head, 'body' => $table_body];
}
