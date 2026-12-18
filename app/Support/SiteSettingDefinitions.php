<?php

namespace App\Support;

class SiteSettingDefinitions
{
    /**
     * Branding and legal settings exposed on the admin "Branding & legal" page.
     *
     * @return array<string, array{label: string, type: string, help?: string}>
     */
    public static function all(): array
    {
        return [
            'hotel_name' => ['label' => 'Hotel name', 'type' => 'text'],
            'short_name' => ['label' => 'Short name', 'type' => 'text', 'help' => 'Used by the browser app manifest.'],
            'title_template' => ['label' => 'Page title template', 'type' => 'text', 'help' => 'Available placeholders: {title}, {hotel_name}, {city}.'],
            'description' => ['label' => 'Site description', 'type' => 'textarea'],
            'keywords' => ['label' => 'Meta keywords', 'type' => 'textarea'],
            'footer_description' => ['label' => 'Footer description', 'type' => 'textarea'],
            'copyright_text' => ['label' => 'Copyright text', 'type' => 'text'],
            'address' => ['label' => 'Address', 'type' => 'textarea'],
            'city' => ['label' => 'City', 'type' => 'text'],
            'country' => ['label' => 'Country', 'type' => 'text'],
            'postal_code' => ['label' => 'Postal code', 'type' => 'text'],
            'geo_region' => ['label' => 'Geo region', 'type' => 'text', 'help' => 'For example, the state or region code.'],
            'geo_latitude' => ['label' => 'Latitude', 'type' => 'text'],
            'geo_longitude' => ['label' => 'Longitude', 'type' => 'text'],
            'phone' => ['label' => 'Phone', 'type' => 'text'],
            'phone_2' => ['label' => 'Additional phone', 'type' => 'text'],
            'email' => ['label' => 'Email', 'type' => 'email'],
            'email_2' => ['label' => 'Additional email', 'type' => 'email'],
            'check_in_time' => ['label' => 'Check-in time', 'type' => 'text', 'help' => 'For example, 15:00. Used for cancellation cut-offs and no-show checks.'],
            'check_out_time' => ['label' => 'Check-out time', 'type' => 'text', 'help' => 'For example, 12:00.'],
            'cancellation_cutoff_mode' => ['label' => 'Cancellation cut-off mode', 'type' => 'text', 'help' => 'Use "hours_before_check_in" (default) or "midnight_before_check_in" / "midnight".'],
            'cancellation_cutoff_hours' => ['label' => 'Free cancellation cut-off (hours before check-in)', 'type' => 'text', 'help' => 'Default: 48. Ignored when the cut-off mode is midnight_before_check_in.'],
            'cancellation_standard_terms' => ['label' => 'Standard cancellation terms', 'type' => 'textarea', 'help' => 'Shown at booking and in confirmations when no rate-plan terms override it.'],
            'deposit_rule_type' => ['label' => 'Guarantee deposit rule', 'type' => 'text', 'help' => 'Use "one_night" (default), "percentage" or "fixed".'],
            'deposit_rule_value' => ['label' => 'Guarantee deposit value', 'type' => 'text', 'help' => 'Percentage (e.g. 30) or fixed amount (e.g. 50000). Not used for one_night.'],
            'id_retention_days' => ['label' => 'Identity document retention (days)', 'type' => 'text', 'help' => 'Scanned ID copies are deleted this many days after check-out. Default: 90.'],
            'logo' => ['label' => 'Logo', 'type' => 'image'],
            'favicon' => ['label' => 'Favicon', 'type' => 'image'],
            'share_image' => ['label' => 'Social share image', 'type' => 'image', 'help' => 'Recommended size: 1200x630 pixels.'],
            'social_facebook' => ['label' => 'Facebook URL', 'type' => 'url'],
            'social_instagram' => ['label' => 'Instagram URL', 'type' => 'url'],
            'social_x' => ['label' => 'X URL', 'type' => 'url'],
            'google_business_profile_url' => ['label' => 'Google Business Profile URL', 'type' => 'url'],
            'google_maps_url' => ['label' => 'Google Maps URL', 'type' => 'url'],
            'location_intro' => ['label' => 'Location page introduction', 'type' => 'textarea'],
            'branch_primary_name' => ['label' => 'Primary branch name', 'type' => 'text'],
            'branch_primary_address' => ['label' => 'Primary branch address', 'type' => 'text'],
            'branch_primary_url' => ['label' => 'Primary branch URL', 'type' => 'url'],
            'branch_primary_map_embed' => ['label' => 'Primary branch map embed URL', 'type' => 'text'],
            'branch_primary_contact_name' => ['label' => 'Primary branch contact name', 'type' => 'text', 'help' => 'Used on the BEO header.'],
            'branch_primary_contact_phone' => ['label' => 'Primary branch contact phone', 'type' => 'text', 'help' => 'Used on the BEO header.'],
            'branch_primary_email' => ['label' => 'Primary branch email', 'type' => 'email'],
            'branch_secondary_name' => ['label' => 'Secondary branch name', 'type' => 'text'],
            'branch_secondary_address' => ['label' => 'Secondary branch address', 'type' => 'text'],
            'branch_secondary_url' => ['label' => 'Secondary branch URL', 'type' => 'url'],
            'branch_secondary_map_embed' => ['label' => 'Secondary branch map embed URL', 'type' => 'text'],
            'theme_color' => ['label' => 'Theme colour', 'type' => 'text'],
            'id_collection_notice' => ['label' => 'Identity document notice', 'type' => 'textarea', 'help' => 'Explain why ID documents are collected. Marked DRAFT for legal review.'],
            'id_retention_period' => ['label' => 'Identity document retention wording', 'type' => 'text', 'help' => 'Shown to guests. The retention job uses "Identity document retention (days)".'],
            'id_access_note' => ['label' => 'Identity document access note', 'type' => 'text'],
            'hero_headline' => ['label' => 'Home hero headline', 'type' => 'text'],
            'hero_subheading' => ['label' => 'Home hero subheading', 'type' => 'textarea'],
            'hero_image' => ['label' => 'Home hero image', 'type' => 'image'],
            'hero_poster' => ['label' => 'Home hero video poster', 'type' => 'image'],
            'testimonials_backdrop' => ['label' => 'Testimonials backdrop image', 'type' => 'image'],
            'amenities_headline' => ['label' => 'Amenities slide headline', 'type' => 'text'],
            'amenities_subheading' => ['label' => 'Amenities slide subheading', 'type' => 'text'],
            'rooms_intro' => ['label' => 'Rooms introduction', 'type' => 'textarea'],
            'features_intro' => ['label' => 'Features introduction', 'type' => 'textarea'],
            'restaurant_name' => ['label' => 'Restaurant name', 'type' => 'text'],
            'dining_short_description' => ['label' => 'Dining short description', 'type' => 'textarea'],
            'dining_section_intro' => ['label' => 'Dining section introduction', 'type' => 'textarea'],
            'spa_name' => ['label' => 'Spa name', 'type' => 'text'],
            'spa_description' => ['label' => 'Spa description', 'type' => 'textarea'],
            'spa_section_intro' => ['label' => 'Spa section introduction', 'type' => 'textarea'],
            'cta_headline' => ['label' => 'Call-to-action headline', 'type' => 'text'],
            'cta_description' => ['label' => 'Call-to-action description', 'type' => 'textarea'],
            'about_story_1' => ['label' => 'About story — paragraph 1', 'type' => 'textarea'],
            'about_story_2' => ['label' => 'About story — paragraph 2', 'type' => 'textarea'],
            'about_mission' => ['label' => 'About mission introduction', 'type' => 'textarea'],
            'about_hero_image' => ['label' => 'About page hero image', 'type' => 'image'],
            'about_story_image' => ['label' => 'About story image', 'type' => 'image'],
            'contact_hero_image' => ['label' => 'Contact page hero image', 'type' => 'image'],
            'dining_hero_image' => ['label' => 'Dining page hero image', 'type' => 'image'],
            'facilities_hero_image' => ['label' => 'Facilities page hero image', 'type' => 'image'],
            'events_hero_image' => ['label' => 'Events page hero image', 'type' => 'image'],
            'offers_hero_image' => ['label' => 'Offers page hero image', 'type' => 'image'],
            'gm_name' => ['label' => 'General manager name', 'type' => 'text'],
            'gm_title' => ['label' => 'General manager title', 'type' => 'text'],
            'gm_bio' => ['label' => 'General manager bio', 'type' => 'textarea'],
            'gm_image' => ['label' => 'General manager image', 'type' => 'image'],
            'chef_name' => ['label' => 'Head chef name', 'type' => 'text'],
            'chef_title' => ['label' => 'Head chef title', 'type' => 'text'],
            'chef_bio' => ['label' => 'Head chef bio', 'type' => 'textarea'],
            'chef_image' => ['label' => 'Head chef image', 'type' => 'image'],
            'spa_director' => ['label' => 'Spa director name', 'type' => 'text'],
            'spa_director_title' => ['label' => 'Spa director title', 'type' => 'text'],
            'spa_director_bio' => ['label' => 'Spa director bio', 'type' => 'textarea'],
            'spa_director_image' => ['label' => 'Spa director image', 'type' => 'image'],
            'events_enquiry_recipient' => ['label' => 'Event enquiry recipient', 'type' => 'email', 'help' => 'Receives the PDF and Word enquiry attachments. Defaults to the main email when blank.'],
            'events_enquiry_cc' => ['label' => 'Event enquiry CC emails', 'type' => 'text', 'help' => 'Separate multiple addresses with commas.'],
            'events_enquiry_bcc' => ['label' => 'Event enquiry BCC emails', 'type' => 'text', 'help' => 'Separate multiple addresses with commas.'],
            'events_enquiry_response_time' => ['label' => 'Event enquiry response time', 'type' => 'text', 'help' => 'Shown on the enquiry page and confirmation email.'],
            'events_enquiry_whatsapp' => ['label' => 'Event enquiry WhatsApp number', 'type' => 'text', 'help' => 'Used for the WhatsApp link in the acknowledgement email.'],
            'events_enquiry_max_duration_days' => ['label' => 'Maximum event duration (days)', 'type' => 'text', 'help' => 'Maximum length of a multi-day event, counting the start and end date. Default: 14.'],
            'enquiry_recipient_email' => ['label' => 'Legacy enquiry recipient', 'type' => 'email', 'help' => 'Fallback when Event enquiry recipient is blank.'],
            'enquiry_cc_emails' => ['label' => 'Legacy enquiry CC emails', 'type' => 'text', 'help' => 'Fallback when Event enquiry CC is blank.'],
            'enquiry_bcc_emails' => ['label' => 'Legacy enquiry BCC emails', 'type' => 'text', 'help' => 'Fallback when Event enquiry BCC is blank.'],
            'turnstile_enabled' => ['label' => 'Enable Cloudflare Turnstile on enquiry forms', 'type' => 'boolean'],
            'turnstile_site_key' => ['label' => 'Turnstile site key', 'type' => 'text'],
            'turnstile_secret_key' => ['label' => 'Turnstile secret key', 'type' => 'text'],
            'powered_by_enabled' => ['label' => 'Show "Powered by INNCORE" credit', 'type' => 'boolean'],
            'banquet_beo_form_code' => ['label' => 'BEO form code', 'type' => 'text', 'help' => 'Default: 6-BP-SM03.'],
            'banquet_manager_email' => ['label' => 'Banquet manager email', 'type' => 'email', 'help' => 'Receives BEO acknowledgement notifications. Defaults to Event enquiry recipient, then main email.'],
            'banquet_operation_head_name' => ['label' => 'Banquet operation head name', 'type' => 'text', 'help' => 'Printed in the BEO footer.'],
            'banquet_operation_head_phone' => ['label' => 'Banquet operation head phone', 'type' => 'text', 'help' => 'Printed in the BEO footer.'],
            'banquet_beo_footer_note' => ['label' => 'BEO footer note', 'type' => 'text', 'help' => 'Optional note printed above the BEO footer.'],
            'vat_rate' => ['label' => 'VAT rate (%)', 'type' => 'text', 'help' => 'Default: 7.5.'],
            'vat_enabled' => ['label' => 'Enable VAT on new banquet calculations', 'type' => 'boolean'],
            'service_charge_enabled_default' => ['label' => 'Enable service charge by default', 'type' => 'boolean'],
            'service_charge_rate' => ['label' => 'Service charge rate (%)', 'type' => 'text', 'help' => 'Default confirmed by management: 10.'],
            'service_charge_taxable' => ['label' => 'Service charge is VATable', 'type' => 'boolean'],
            'prices_include_tax' => ['label' => 'Banquet prices include VAT', 'type' => 'boolean'],
            'banquet_pricing_recalculation_permission' => ['label' => 'Required permission for price recalculation', 'type' => 'text', 'help' => 'Default: banquet.pricing.recalculate.'],
            'maintenance_urgency_critical_definition' => ['label' => 'Maintenance Critical urgency definition', 'type' => 'text', 'help' => 'Default: Must be dealt with immediately.'],
            'maintenance_urgency_urgent_definition' => ['label' => 'Maintenance Urgent urgency definition', 'type' => 'text', 'help' => 'Default: Needs a timeline (expected completion date).'],
            'maintenance_urgency_normal_definition' => ['label' => 'Maintenance Normal urgency definition', 'type' => 'text', 'help' => 'Default: To be prioritised.'],
            'maintenance_head_email' => ['label' => 'Maintenance head email', 'type' => 'email', 'help' => 'Receives Critical maintenance notifications and pending report shares by default.'],
            'maintenance_gm_email' => ['label' => 'General Manager email (maintenance)', 'type' => 'email', 'help' => 'Receives Critical maintenance notifications and pending report shares by default.'],
            'maintenance_report_recipients' => ['label' => 'Pending Jobs report recipients', 'type' => 'text', 'help' => 'Comma-separated emails for the Pending Jobs report share. Defaults to Maintenance head and General Manager emails.'],
            'maintenance_report_schedule_enabled' => ['label' => 'Enable scheduled Pending Jobs report', 'type' => 'boolean', 'help' => 'Sends the default Pending Jobs report automatically.'],
            'maintenance_report_schedule_day' => ['label' => 'Pending Jobs report schedule day', 'type' => 'text', 'help' => 'Default: monday.'],
            'maintenance_report_schedule_time' => ['label' => 'Pending Jobs report schedule time', 'type' => 'text', 'help' => '24-hour time in Africa/Lagos. Default: 08:00.'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function validationRules(): array
    {
        $rules = [];

        foreach (self::all() as $key => $definition) {
            $rules[$key] = match ($definition['type']) {
                'image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:2048',
                'email' => 'nullable|email|max:255',
                'url' => 'nullable|url|max:2048',
                'textarea' => 'nullable|string|max:5000',
                'boolean' => 'nullable|boolean',
                default => 'nullable|string|max:255',
            };
        }

        $rules['share_image'] = 'nullable|file|mimes:jpg,jpeg,png,webp|max:2048|dimensions:min_width=1200,min_height=630';

        return $rules;
    }
}
