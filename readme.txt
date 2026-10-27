=== IronPhantom Fraud Defense ===
Contributors: izioh1979
Tags: woocommerce, fraud detection, bot detection, vpn detection, ip reputation
Requires at least: 6.1
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
WC requires at least: 7.0
WC tested up to: 10.1

AI-assisted fraud detection, bot monitoring, and behavioral threat intelligence for WooCommerce stores.

== Description ==

**IronPhantom Fraud Defense — Behavioral Threat Intelligence and Fraud Analysis for WooCommerce.**

=== The Problem: How Cyberattacks Against E-commerce Stores Begin ===

Every day, data breaches affecting companies and digital platforms expose login credentials, email addresses, personal information, and, in some cases, payment card data.

Stolen information may be sold through criminal marketplaces, publicly distributed, or reused in fraudulent activities.

**Data theft is often only the beginning.**

Once obtained, compromised information can be exploited through bots, automated scripts, and distributed infrastructure to perform repeated login attempts, authentication requests, and payment transactions across different websites.

**An online store does not need to suffer a data breach to become a target.**

Credentials and payment information stolen elsewhere can be used against legitimate e-commerce features, including customer login, registration, shopping carts, and checkout systems.

These threats affect large marketplaces as well as small and medium-sized online businesses.

=== The Main Automated Threats ===

**Credential Stuffing and Account Takeover (ATO)**

Credential stuffing involves the automated reuse of email and password combinations obtained from previous data breaches.

Attackers use bots and automated scripts to attempt unauthorized access to customer accounts, exploiting password reuse across different services.

Successful attempts can lead to Account Takeover (ATO), potentially exposing personal information or enabling unauthorized account activity.

**Card Testing and Carding**

Stolen credit and debit card information may be reused in fraudulent payment attempts.

During card testing attacks, automated systems submit repeated payment requests, sometimes involving small amounts, to determine whether compromised payment cards remain valid.

An online store can become a testing environment for stolen payment information without having suffered a security breach itself.

These activities may cause repeated declined payments, operational costs, payment disputes, and potential chargebacks.

**Sophisticated Bots and Automated Abuse**

Sophisticated bots can imitate legitimate browser behavior, rotate IP addresses, use proxy networks, and distribute requests over time to make detection more difficult.

For merchants, distinguishing legitimate customers from suspicious automated activity becomes increasingly challenging when relying only on standard e-commerce platform information.

When suspicious activity is recognized too late, an order may already have been processed or shipped.

=== The Solution: How IronPhantom Helps E-commerce Businesses ===

**IronPhantom Fraud Defense** is a behavioral threat intelligence and fraud analysis software platform designed to help online businesses identify suspicious behavior, automated attacks, and potentially fraudulent transactions.

The platform transforms technical, behavioral, network, and transactional signals into meaningful risk intelligence.

Rather than evaluating individual events in isolation, IronPhantom correlates multiple indicators to highlight suspicious patterns and activities that may require further investigation.

=== Multi-Layer Risk Analysis and Signal Correlation ===

IronPhantom analyzes different categories of security and transaction information:

* **Behavioral Analysis:** Interaction patterns, session duration, browsing activity, and automation-related indicators through the optional behavioral sensor.
* **Network Intelligence:** IP reputation, VPN and proxy usage, anonymization indicators, and potentially suspicious network connections.
* **Transaction Analysis:** Unusual orders, repeated checkout attempts, and patterns potentially associated with card testing or payment abuse.
* **Credential Risk Intelligence:** Indicators associated with email addresses exposed in known data breaches and potential credential compromise.
* **Technical Anomaly Detection:** Browser information, session metadata, user-agent characteristics, and other relevant technical signals.

**Why Signal Correlation Matters**

A single indicator, such as VPN usage or an unusually short session, does not necessarily indicate fraud.

However, when multiple suspicious indicators occur together, their correlation may reveal a more significant risk.

IronPhantom helps merchants identify these situations and focus their attention on activities requiring additional verification.

=== Integrated WooCommerce Fraud Monitoring Dashboard ===

IronPhantom provides a WooCommerce fraud monitoring dashboard that makes risk intelligence accessible without requiring merchants to interpret complex technical logs.

Through the dashboard, merchants can:

* **Identify Potentially Risky Transactions:** Highlight orders associated with suspicious indicators.
* **Understand Risk Signals:** Review the technical, behavioral, network, and transactional information contributing to risk assessments.
* **Support Operational Decisions:** Evaluate whether additional checks are necessary before order fulfillment and shipment.

The objective is to make relevant risk information more visible and easier to investigate, rather than overwhelming merchants with isolated alerts.

=== Fraud Intelligence Without Automatic Checkout Blocking ===

E-commerce security should not become an obstacle for legitimate customers.

Overly aggressive fraud prevention systems may interrupt genuine purchases and negatively affect customer experience.

IronPhantom follows a risk intelligence and decision-support approach.

In its current configuration, it does not automatically block checkout, cancel orders, or interrupt payment processing.

Merchants retain control over decisions to review, verify, approve, hold, cancel, or fulfill orders.

=== Independent Backend Architecture ===

IronPhantom Fraud Defense is more than a traditional WordPress security plugin.

It is a behavioral threat intelligence and fraud analysis platform built around an independent backend infrastructure.

The WooCommerce integration collects relevant signals and displays risk intelligence through the integrated dashboard.

The main risk analysis and signal correlation processes take place outside the WooCommerce installation, reducing local computational requirements and providing the foundation for future integrations with other e-commerce platforms.

=== Better Risk Visibility for Your E-commerce Business ===

Cyberattacks against online stores do not necessarily begin with a fraudulent transaction.

They may originate earlier through stolen credentials, compromised payment information, data breaches, and automated attacks.

Recognizing suspicious indicators helps merchants better understand what is happening within their e-commerce environment.

**IronPhantom Fraud Defense** makes suspicious activities more visible, correlates different risk signals, and provides actionable intelligence to support informed decisions.

**IronPhantom Fraud Defense — Make Threats Visible. Understand the Risk. Protect Your E-commerce Business.**

== Installation ==

1. Install and activate IronPhantom Fraud Defense from the WordPress Plugins menu.
2. Review and accept the Privacy Policy and Terms of Use.
3. Complete the setup wizard to generate the store's API key and connect to MGFirewallAI.
4. Open the IronPhantom dashboard from the WordPress administration sidebar.
5. Configure optional features as needed.

WooCommerce must be installed and active.

== Frequently Asked Questions ==

= Does IronPhantom automatically block checkout or make decisions about orders? =

No. In its current configuration, IronPhantom does not automatically block checkout, interrupt payments, cancel orders, issue refunds, or stop shipments.

It provides risk indicators and decision-support information. Merchants remain responsible for deciding whether to approve, review, verify, hold, cancel, refund, or fulfill an order.

Risk assessments do not guarantee that an order is fraudulent or safe.

= What does the Behavioral AI Sensor do? =

The optional Behavioral AI Sensor analyzes interaction patterns such as mouse movements, scrolling behavior, click timing, session duration, and technical browser signals.

These indicators help identify patterns potentially associated with bots, automated checkout abuse, credential stuffing, and suspicious sessions.

The sensor is disabled by default and must be manually enabled by the merchant after reviewing the relevant privacy information.

It is not intended to record payment card numbers, CVV codes, plaintext passwords, or private form contents.

= What data does IronPhantom process, and are external services involved? =

After the merchant accepts the required privacy information and activates the service, IronPhantom connects to the MGFirewallAI backend for fraud risk analysis.

Depending on the configuration, processed data may include order references, email addresses or pseudonymized identifiers, IP addresses, order amounts, timestamps, browser information, session metadata, and optional behavioral signals.

IronPhantom does not collect or store full payment card numbers, CVV codes, plaintext passwords, or banking credentials.

The service uses MGFirewallAI (https://redflagai.tech) to analyze fraud signals and return risk information to WooCommerce.

Depending on the enabled features, risk analysis may involve external intelligence providers including:

* FraudLabs Pro (https://www.fraudlabspro.com) for fraud risk intelligence.
* ProxyCheck (https://proxycheck.io) for IP, VPN, and proxy intelligence.
* Have I Been Pwned (https://haveibeenpwned.com) for credential exposure intelligence.

For details about data processing, service conditions, and applicable privacy practices, see the IronPhantom Privacy Policy and Terms of Use linked below.

= How does identity verification through Didit work? =

Where available, IronPhantom supports identity verification through Didit (https://didit.me) for high-risk transactions or high-value orders.

Verification is performed externally by Didit when the merchant initiates the verification workflow.

IronPhantom receives only the limited verification result or status required to support the merchant's decision.

IronPhantom does not store identity document images, biometric data, facial recognition data, or government identification files.

The Verify User feature is available during the 5-day Pro trial and with an active Pro subscription, subject to the current service configuration.

= Is IronPhantom free, and where can I find additional information? =

IronPhantom is currently available for testing and evaluation without payment where access is provided.

A 5-day Pro trial may be available to evaluate selected advanced features. Feature availability depends on the current service configuration.

For additional details about privacy, data processing, external services, and service conditions, please refer to:

* Privacy Policy: https://redflagai.tech/privacy-policy
* Terms of Use: https://redflagai.tech/terms-of-use.html