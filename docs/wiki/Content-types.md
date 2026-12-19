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

### Mobile units

A location with the *Location Types* term whose slug is `mobile-unit` is a mobile unit: it travels, so it has no address to send a patient to. Create the term once in WP-Admin under **Locations > Types of Locations**, with exactly that slug, and set it on each unit. For a mobile unit, and for a child location that takes its street address from one:

- The address, the map pin and the *Get Directions* buttons are left out of the location page, its parking map, its cards and the provider pages that list it. Its phone numbers, email and other contact information still show.
- The page title names no city, and the structured data carries no address for it.
- The REST fields for its address, pin and directions are empty, and a provider's entry for it has no pin or directions.
- The Doximity list and export treat it as no location: a provider's office address comes from their first published location that is not a mobile unit, and a provider whose only location is a mobile unit gets no row.

The address, pin and region stay stored and required, so nothing about editing the location changes. Keep the unit excluded from the [Business Profile sync](Business-Profile-sync.md) with its two exclusion switches.
