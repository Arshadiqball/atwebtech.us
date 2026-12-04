<?php

declare(strict_types=1);

// DRAFT legal content. Must be reviewed and completed by the site owner and qualified counsel before launch.
// Bracketed placeholders are intentionally left unfilled; do not invent entity details.

return [
    'privacy' => [
        'title' => 'Privacy policy',
        'updated' => '4 December 2026',
        'body' => <<<'HTML'
<p>This policy explains what information atwebtech collects, why it is collected, how it is used, how long it is kept, and how you can delete it. It covers the website at https://atwebtech.us/, the waitlist, the contact form, a workspace account, and a YouTube channel you choose to connect.</p>
<p><strong>Who we are:</strong> atwebtech.us is operated by atwebtech, 3672 S 16th Ave, Tucson, AZ 85713, US. You can email <a href="mailto:info@atwebtech.us">info@atwebtech.us</a> or use the <a href="/contact">contact form</a>.</p>

<h2>Information we collect</h2>
<h3>Waitlist</h3>
<p>When you join the waitlist we store your email address, the optional role you select (for example, creator or agency), which form you used, and the date and time. If you arrived from an ad or an email, we also store the campaign name and source from that link, and the click id when the ad network adds one.</p>
<h3>Contact form</h3>
<p>When you send a message we store your name, email address, chosen topic, your message, and the date and time.</p>
<h3>Workspace account</h3>
<p>When you create a workspace account we store your name, email address, and a password that is stored only as a hash. We do not store the password itself.</p>
<h3>YouTube and other Google user data</h3>
<p>If you connect a YouTube channel, you sign in on Google’s own screen and choose the channel. atwebtech then receives:</p>
<ul>
  <li>The channel’s name, picture, and channel id, so we can show that channel in your workspace.</li>
  <li>Permission to upload a video you scheduled, using the video file, title, and description you provided, at the time you chose.</li>
  <li>An access token and a refresh token from Google. These are encrypted before they are stored, and they are used only to keep that connection working.</li>
  <li>Only if you turn on Insights for YouTube: read-only YouTube Analytics data (views, watch time, likes, comments, and shares for your videos), so we can show your results in your workspace.</li>
  <li>Only if you turn on the Community inbox for YouTube: the comments on your videos, and permission to post a reply that you write and send from the inbox.</li>
</ul>
<p>atwebtech does not read your Gmail, Google Drive, or contacts. It does not delete your videos or change your channel settings, and it posts a comment reply only when you send one. It does not use Google user data for advertising, it does not use it to train AI or machine-learning models, and it does not sell Google user data.</p>
<h3>How we share Google user data</h3>
<p>We do not sell, rent, or trade Google user data, and we do not share it with advertisers, data brokers, or AI model providers. Google user data is shared, transferred, or disclosed only in these cases:</p>
<ul>
  <li><strong>Back to Google:</strong> when atwebtech uploads a video you scheduled or posts a reply you wrote, the content you provided is sent to YouTube through Google’s APIs. This is the action you asked for.</li>
  <li><strong>Our hosting provider:</strong> InterServer, Inc. (United States) hosts the servers and database where your channel name, picture, encrypted tokens, and stats are stored. It processes this data only to run atwebtech for us and has no right to use it for anything else.</li>
  <li><strong>People in your workspace:</strong> teammates or clients you invite to your workspace can see the connected channel and its stats, as you choose.</li>
  <li><strong>When the law requires it:</strong> if we must comply with a valid legal process, such as a court order, or to protect the safety of people or the service. We share only what is required.</li>
  <li><strong>If the business changes hands:</strong> in a merger or sale, Google user data would move only under this same policy, and we would tell you first.</li>
</ul>
<p>The Meta advertising measurement and Stripe payments described below never receive Google user data.</p>
<h3>How we protect sensitive data</h3>
<ul>
  <li><strong>Encryption in transit:</strong> all traffic to atwebtech.us and between our servers and Google uses HTTPS (TLS).</li>
  <li><strong>Encryption at rest:</strong> Google access and refresh tokens, and the tokens for every other connected network, are encrypted with authenticated encryption (libsodium XSalsa20-Poly1305) before they are written to the database. The key is kept outside the database and outside the code repository.</li>
  <li><strong>Passwords:</strong> account passwords are stored only as a salted one-way hash.</li>
  <li><strong>Access control:</strong> each workspace sees only its own channels and data. Only a small number of authorized staff can reach the servers, using SSH keys, and only to run and support the service.</li>
  <li><strong>Least privilege:</strong> we request only the Google permissions a feature needs, and the optional ones only when you turn that feature on.</li>
  <li><strong>Revocation and deletion:</strong> disconnecting a channel revokes our access with Google and deletes its stored tokens. You can also remove atwebtech’s access at any time from your <a href="https://myaccount.google.com/permissions" rel="noopener">Google Account permissions</a>.</li>
  <li><strong>Incidents:</strong> if we learn of a breach affecting your data, we will notify you and the relevant authorities as the law requires.</li>
</ul>
<p>atwebtech's use and transfer to any other app of information received from Google APIs will adhere to the <a href="https://developers.google.com/terms/api-services-user-data-policy">Google API Services User Data Policy</a>, including the Limited Use requirements.</p>
<h3>Technical information</h3>
<p>To protect the forms from abuse we store a one-way keyed hash derived from your IP address (not the address itself) and your browser's user-agent string. We also record form attempts for a short period to apply rate limits.</p>
<h3>Cookies</h3>
<p>This site sets one essential session cookie. It protects forms against cross-site request forgery, shows the result of a form submission, and remembers the campaign link you arrived from until you close the browser. When Meta advertising measurement is turned on (see below), the Meta Pixel also sets advertising cookies named <code>_fbp</code> and <code>_fbc</code>. These are not set if your browser sends the Global Privacy Control signal.</p>
<h3>Advertising measurement (Meta)</h3>
<p>We advertise on Facebook and Instagram. To learn which ads lead people to sign up or subscribe, this site can use the Meta Pixel in your browser and Meta’s Conversions API from our server. When it is on, Meta receives: the pages you visit on this site, and when you join the waitlist, send a message, create an account, start checkout, or subscribe (with the plan’s price). It also receives your email address in hashed form (an irreversible code, never the address itself), a hashed account number, your IP address, your browser type, and Meta’s cookie or ad-click identifiers. Meta uses this to measure and improve our ads, under <a href="https://www.facebook.com/privacy/policy/" rel="noopener">Meta’s privacy policy</a>. We never send Meta the content of your messages, posts, or connected accounts.</p>
<p><b>Opting out:</b> turn on Global Privacy Control in your browser (we honor it automatically, and nothing is sent to Meta), block third-party cookies, change your <a href="https://www.facebook.com/adpreferences/" rel="noopener">Facebook ad preferences</a>, or email us to opt out.</p>
<h3>Payments</h3>
<p>Paid plans are processed by Stripe. Your card details go directly to Stripe and never reach our servers. We keep your plan, the number of channels, billing period, subscription status, and Stripe customer ID so we can provide the plan you pay for.</p>
<h3>Interactive demo</h3>
<p>Demo interactions, such as moving idea cards or typing a reply, run entirely in your browser. They are not sent to or stored on our servers.</p>

<h2>How we use information</h2>
<ul>
  <li>To send atwebtech product updates and early-access news to waitlist members.</li>
  <li>To read and reply to messages sent through the contact form.</li>
  <li>To run your workspace account and show a YouTube channel you connected.</li>
  <li>To upload videos you scheduled to that YouTube channel.</li>
  <li>To keep the website secure and prevent spam.</li>
</ul>
<p>We do not sell personal information for money. The website host stores this information so the site can run, the email provider delivers messages you asked us to send, and Stripe processes payments. They process it only for those purposes. Sharing data with Meta for ad measurement, described above, may count as “sharing” for advertising under California law; you can opt out at any time with Global Privacy Control or by contacting us.</p>

<h2>How long we keep it</h2>
<p>Waitlist and contact records are kept until you ask us to delete them, or until we no longer need them to reply to you or to send the updates you requested. A connected YouTube channel, its name and picture, and its encrypted tokens are kept until you disconnect the channel or ask us to delete them. A video file you attached to a scheduled post is kept until the post is sent or you delete the post. Security logs are kept only for a short period.</p>

<h2>Your choices and rights</h2>
<p>You can disconnect a connected channel in your workspace at any time. Disconnecting revokes atwebtech’s access to that channel. You can ask us to access, correct, or delete the information we hold about you, including your account, waitlist entry, messages, channel name, picture, and tokens, by emailing <a href="mailto:info@atwebtech.us">info@atwebtech.us</a> or using the <a href="/contact">contact form</a>. The steps are also on the <a href="/data-deletion">data deletion</a> page. California residents can also opt out of sharing for advertising, and we will not treat you differently for using any of these rights.</p>

<h2>Changes to this policy</h2>
<p>We will update this page if our practices change. The date at the top of this page is the date of the latest change.</p>
HTML,
    ],
    'deletion' => [
        'title' => 'Data deletion',
        'updated' => '19 November 2026',
        'body' => <<<'HTML'
<p>You can ask atwebtech to delete the personal information we hold about you. This page explains how. It applies to your workspace account, the waitlist, contact messages, and information received when you connect a channel, including data from Google, YouTube, Facebook, Instagram, and Threads.</p>
<p>atwebtech.us is operated by atwebtech, 3672 S 16th Ave, Tucson, AZ 85713, US.</p>

<h2>Delete it yourself</h2>
<p>Signed in, open Account and choose Delete account, on the website or in the atwebtech app (More, then Account). After you enter your password and confirm, your account, your workspace and everything in it are deleted at once, and a paid plan is cancelled first.</p>

<h2>How to ask</h2>
<p>You can also ask us to do it. Email <a href="mailto:info@atwebtech.us">info@atwebtech.us</a> or use the <a href="/contact">contact form</a>. Use the subject “Delete my data” and include the email address on your atwebtech account. If you connected a channel, include the account or Page name so we can find the right record.</p>

<h2>What we delete</h2>
<ul>
  <li>Your workspace account, including your name, email address, and password hash.</li>
  <li>Connected channel names, pictures, and the encrypted access tokens stored for those channels.</li>
  <li>Posts, drafts, and uploaded files saved in your workspace.</li>
  <li>Your waitlist entry and contact messages, when you ask for those to be removed.</li>
</ul>
<p>Disconnecting a channel in the workspace revokes atwebtech’s access to that channel. A deletion request removes the stored record as well.</p>

<h2>After the request</h2>
<p>We delete the information described above and email you when it is done. We may keep a short security log that does not include the content of your account, and we may keep a record of the deletion request itself.</p>
<p>More detail is in the <a href="/privacy">privacy policy</a>.</p>
HTML,
    ],
    'terms' => [
        'title' => 'Terms of use',
        'draft' => true,
        'body' => <<<'HTML'
<p>These terms govern your use of the atwebtech.us website. By using the site you agree to them.</p>
<p><strong>Operator:</strong> [Legal entity name], [Registered address].</p>

<h2>About this website</h2>
<p>atwebtech is a product in development. This website describes planned features and includes interactive demonstrations that use sample data. Demonstrations do not connect to social accounts, publish content, send messages, or produce live AI results.</p>
<p>Descriptions of features, integrations, and timelines reflect current plans and may change. Nothing on this site is an offer to sell or a commitment to deliver a particular feature.</p>

<h2>Waitlist</h2>
<p>Joining the waitlist does not create an account, a purchase, or a guarantee of access. [Owner to confirm any early-access terms.]</p>

<h2>Acceptable use</h2>
<ul>
  <li>Do not attempt to disrupt, overload, or gain unauthorised access to the site.</li>
  <li>Do not submit unlawful, abusive, or misleading content through forms.</li>
  <li>Do not send passwords, payment details, or other sensitive information through the contact form.</li>
</ul>

<h2>Content and trademarks</h2>
<p>Site content, design, and the atwebtech name and logo belong to [Legal entity name] unless stated otherwise. Social platform names and logos belong to their respective owners and are used only to identify planned integrations; their use does not imply partnership or endorsement.</p>

<h2>Guides and resources</h2>
<p>Articles are general information, not professional advice.</p>

<h2>Disclaimers and liability</h2>
<p>[Owner and counsel to provide disclaimer, limitation of liability, and governing law clauses appropriate to the operating jurisdiction.]</p>

<h2>Changes</h2>
<p>We may update these terms. [Add effective date on publication.]</p>
HTML,
    ],
];
