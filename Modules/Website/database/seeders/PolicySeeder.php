<?php

namespace Modules\Website\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Website\Models\Policy;

class PolicySeeder extends Seeder
{
    public function run(): void
    {
        $policies = [
            [
                'slug' => 'privacy-policy',
                'title' => 'Privacy Policy',
                'body' => <<<'TEXT'
DRAFT — FOR LEGAL REVIEW

This Privacy Policy explains how the hotel collects, uses, stores, and shares personal information when you use this website or stay with us.

1. Information we collect
We may collect your name, contact details, booking details, payment references, and the identity document details required for guest verification and check-in.

2. Why we collect it
We use personal information to process bookings, verify identity where required by law or hotel policy, provide accommodation and related services, respond to enquiries, and meet legal and accounting obligations.

3. Legal basis and consent
Where consent is required, we ask for it at the point of collection. You may withdraw consent where the law allows, but some services may then be unavailable.

4. Retention
We keep personal information only for as long as necessary for the purposes above and for any period required by law. Retention period: [INSERT RETENTION PERIOD].

5. Access and sharing
Access is limited to staff and service providers who need the information to perform their duties. Identity document access is limited to: [INSERT ACCESS ROLES]. We may share information with payment processors, booking channels, professional advisers, or authorities where required by law.

6. Security
We use administrative, technical, and physical safeguards appropriate to the sensitivity of the information. No method of transmission or storage is completely secure.

7. Your rights
Subject to applicable law, you may request access, correction, or deletion of your personal information, or object to certain processing. Contact: [INSERT PRIVACY CONTACT].

8. Changes
We may update this policy from time to time. The current version will be published on this page.

[INSERT JURISDICTION-SPECIFIC DISCLOSURES]
TEXT,
            ],
            [
                'slug' => 'terms-of-service',
                'title' => 'Terms of Service',
                'body' => <<<'TEXT'
DRAFT — FOR LEGAL REVIEW

These Terms of Service govern use of this website and the booking of accommodation and related services.

1. Bookings
A booking request is subject to availability and confirmation. Rates, inclusions, taxes, and cancellation terms are shown during the booking process or in the applicable rate plan.

2. Guest obligations
You agree to provide accurate information, present valid identification where required, comply with hotel rules, and pay all charges due for your stay.

3. Check-in and check-out
Check-in and check-out times are shown on the website or in your confirmation. Early check-in, late check-out, and extensions are subject to availability and may incur charges.

4. Conduct and liability
Guests are responsible for damage caused by their party. The hotel may refuse or end a stay for unlawful conduct, safety risks, or material breach of these terms, subject to applicable law.

5. Payments
Payments are processed by the payment providers identified at checkout. The hotel does not store full card details. Currency, taxes, and fees are shown before payment.

6. Cancellations and refunds
Cancellation and refund terms are set out in the Cancellation and Refund Policy and the applicable rate plan.

7. Governing law and disputes
These terms are governed by the laws of [INSERT JURISDICTION]. Disputes will be handled by the courts or dispute process identified in [INSERT DISPUTE TERMS].

8. Contact
Questions about these terms: [INSERT CONTACT EMAIL].

[INSERT JURISDICTION-SPECIFIC DISCLOSURES]
TEXT,
            ],
            [
                'slug' => 'cancellation-and-refund-policy',
                'title' => 'Cancellation and Refund Policy',
                'body' => <<<'TEXT'
DRAFT — FOR LEGAL REVIEW

This Cancellation and Refund Policy explains how cancellations, amendments, no-shows, and refunds are handled.

1. Rate-specific terms
The cancellation window and any charge are shown on the rate plan selected at booking. Where a rate plan differs from this summary, the rate plan terms apply.

2. Cancellation windows
Standard cancellation window: [INSERT CANCELLATION WINDOW].
Late cancellation charge: [INSERT LATE CANCELLATION CHARGE].
No-show charge: [INSERT NO-SHOW CHARGE].

3. How to cancel
Cancel through the booking management link in your confirmation email or by contacting [INSERT RESERVATIONS CONTACT]. Please keep your booking reference.

4. Refunds
Approved refunds are returned to the original payment method where possible. Processing times depend on the payment provider and your bank. Refund currency and any provider fees are governed by the payment provider terms.

5. Non-refundable amounts
Taxes, third-party charges, consumed services, and non-refundable rate amounts may not be refundable. Any exceptions require written approval from an authorised hotel representative.

6. Amendments
Date or room changes are subject to availability and any rate difference. The hotel will confirm any amendment and associated charges before applying them.

7. Force majeure
Where a stay cannot be provided for reasons outside the hotel's reasonable control, the hotel will offer alternative dates, a credit, or a refund as required by applicable law.

8. Contact
Cancellation and refund questions: [INSERT RESERVATIONS CONTACT].

[INSERT JURISDICTION-SPECIFIC DISCLOSURES]
TEXT,
            ],
        ];

        foreach ($policies as $policy) {
            Policy::updateOrCreate(
                ['slug' => $policy['slug']],
                [
                    'title' => $policy['title'],
                    'body' => $policy['body'],
                    'status' => 'draft',
                    'is_draft' => true,
                ]
            );
        }
    }
}
