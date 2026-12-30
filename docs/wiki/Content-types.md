Every post type and taxonomy the plugin registers. All of them are public unless marked otherwise.

## Post types

| Post type | Slug |
| --- | --- |
| Providers | `provider` |
| Locations | `location` |
| Areas of Expertise | `expertise` |
| Conditions | `condition` |
| Treatments and Procedures | `treatment` |
| Clinical Resources | `clinical-resource` |

## Taxonomies on providers and locations

| Taxonomy | Slug |
| --- | --- |
| Service Lines | `service_line` |
| Patient Types | `patient_type` |
| Languages | `language` |
| Portals | `portal` |
| UAMS Brand Organizations | `brand_organization_uams` |
| Third-Party Brand Organizations | `brand_organization` |
| Editor Groups (private, see [Roles and editor groups](Roles-and-editor-groups.md)) | `editor_group` |

## Taxonomies on providers

| Taxonomy | Slug |
| --- | --- |
| Clinical Degrees and Credentials | `degree` |
| Clinical Specializations | `clinical_title` |
| Clinical Administrative Titles | `clinical_admin_title` |
| Hospital Affiliations | `affiliation` |
| Institute Affiliations | `institute_affiliation` |
| Position Types | `academic_position` |
| UAMS Colleges | `academic_college` |
| Education and Training Organizations | `school` |
| Education and Training Types | `educationtype` |
| Residency Years | `residency_year` |
| Academic Departments | `academic_department` |
| Faculty Titles | `academic_title` |
| Academic Administrative Titles | `academic_admin_title` |
| Specialty and Subspecialty Certificates | `board` |
| Certifying Bodies | `certifying_body` |
| Health Care Professional Associations | `association` |
| Recognition Lists | `recognition` |
| Google Business Profile Categories for Providers | `gmb_cat_provider` |

## Taxonomies on locations

| Taxonomy | Slug |
| --- | --- |
| Regions | `region` |
| Location Types | `location_type` |
| Facilities | `building` |
| Parking Facilities | `parking` |
| Google Business Profile Categories for Locations | `gmb_cat_location` |

The two *Google Business Profile Categories* taxonomies supply the categories the [Business Profile sync](Business-Profile-sync.md) writes.

A child location follows its parent on whether the sync leaves it out, unless *Override Parent Google Business Profile Exclusion?* is on for the child.

### Mobile units

A location with the *Location Types* term whose slug is `mobile-unit` is a mobile unit: it travels, so it has no address to send a patient to. Create the term once in WP-Admin under **Locations > Types of Locations**, with exactly that slug, and set it on each unit. For a mobile unit, and for a child location that takes its street address from one:

- The address, the map pin and the *Get Directions* buttons are left out of the location page, its parking map, its cards and the provider pages that list it. Its phone numbers, email and other contact information still show.
- The page title names no city, and the structured data carries no address for it.
- The REST fields for its address, pin and directions are empty, and a provider's entry for it has no pin or directions.
- The Doximity list and export treat it as no location: a provider's office address comes from their first published location that is not a mobile unit, and a provider whose only location is a mobile unit gets no row.

The address, pin and region stay stored and required, so nothing about editing the location changes. Keep the unit excluded from the [Business Profile sync](Business-Profile-sync.md) with its two exclusion switches.

### Hours that vary

In a location's *Typical In-Person Hours* tab, choosing Yes for *Do the location's typical in-person hours of operation vary?* shows a second question, *Are the location's in-person hours represented on a calendar?* Both are required while they show.

| Answer | Field that shows | Field name |
| --- | --- | --- |
| No | *Information about the Location's Variable Hours of Operation*, a description of how the hours work | `location_hours_variable_info` |
| Yes | *LiveWhale Calendar ID Number of Widget*, the ID of the calendar that shows the hours: `2` in `<div class="lwcw" data-options="id=2&format=html">` | `location_hours_variable_calendar_id` |

The question itself is stored as `location_hours_variable_calendar`, `1` for Yes and `0` for No. A location saved before the question existed has no answer: the editor shows its description as before, and its stored values do not change until it is edited and saved. On the location page:

- **Hours on a calendar, with an ID:** a *Schedule* section, headed with the location's title (for example *Mobile Health Unit Schedule*), follows the *About* section and shows the LiveWhale calendar widget for that ID. The *Hours Vary* heading and description are left out of the hours column. The calendar loads in the visitor's browser, so the page shows the section whether or not the calendar has events.
- **Hours on a calendar, with no ID:** neither the *Schedule* section nor the *Hours Vary* heading shows.
- **Hours that vary without a calendar:** the *Hours Vary* heading and description show, as before.
- **Hours that do not vary:** the typical hours show, as before. A calendar answer or ID left from before is ignored.

The *After Hours* text shows in every case where it showed before.

## Provider worker fields

The General Details tab of a provider profile records three optional facts. Nothing in the plugin acts on them, and no public page, block, export or REST response prints them.

| Field | Choices | Shown when |
| --- | --- | --- |
| *Is the Provider Currently a UAMS Worker?* | Yes, No | Always |
| *UAMS Worker Subtype* | Employee (paid by UAMS), Contingent Worker (works for UAMS without being its employee) | Worker is Yes |
| *UAMS Employee Subtype* | Regular, Temporary, Less-Than-Annual Appointment (the kind of appointment) | Worker is Yes and the subtype is Employee |

An unanswered field stays empty, which is different from No.
