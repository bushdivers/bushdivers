<script setup lang="ts">
import { Head } from '@inertiajs/vue3'

import PublicLayout from '@/layouts/PublicLayout.vue'

// The policy text is kept word for word from the previous page; only the
// layout has changed. Edit the wording deliberately, not in a redesign.
defineOptions({ layout: [] })
</script>

<template>
  <Head title="Privacy policy" />
  <PublicLayout>
    <article
      class="mx-auto max-w-[68ch] px-5 py-12 text-foreground-2 lg:py-16 [&_h2]:mt-10 [&_h2]:mb-3 [&_h2]:text-lg [&_h2]:font-bold [&_h2]:text-foreground [&_li]:mt-1.5 [&_p]:mt-3 [&_ul]:mt-3"
    >
      <h1 class="text-[28px] font-bold text-foreground">
        Cookies &amp; Privacy Policy
      </h1>
      <p>
        We are committed to safeguarding the privacy of our website visitors;
        this policy sets out how we will treat your personal information. As a
        data controller we take all necessary steps to comply with the relevant
        Data Protection Acts and GDPR guidelines.
      </p>

      <h2>What information do we collect?</h2>
      <p>
        We may collect, store and use the following kinds of personal
        information:
      </p>
      <ul>
        <li>
          a) information about your computer and about your visits to and use of
          this website (including your IP address, geographical location,
          browser type and version, operating system, referral source, length of
          visit, page views, website and navigation);
        </li>
        <li>
          b) information that you provide to us for the purpose of registering
          as a pilot (including Full name, country of residence and email
          address); and
        </li>
        <li>c) any other information that you choose to send to us.</li>
      </ul>

      <h2>Cookies</h2>
      <p>
        A cookie consists of information sent by a web server to a web browser,
        and stored by the browser. The information is then sent back to the
        server each time the browser requests a page from the server. This
        enables the web server to identify and track the web browser.
      </p>
      <p>
        We use both session cookies and persistent cookies on the website. We
        use the session cookies to keep track of you whilst you navigate the
        website. We use the persistent cookies to enable our website to
        recognise you each time you visit.
      </p>
      <p>
        Session cookies will be deleted from your computer when you close your
        browser. Persistent cookies will remain stored on your computer until
        deleted, or until they reach a specified expiry date.
      </p>
      <p>
        For further information on Cookies please visit
        <a
          href="http://www.allaboutcookies.org"
          target="_blank"
          rel="noopener"
          class="font-semibold text-primary-text underline underline-offset-4"
          >http://www.allaboutcookies.org</a
        >.
      </p>

      <h2>Using your Personal Data</h2>
      <p>
        Personal information submitted to us via this website will be used for
        the purposes specified in this privacy policy or in relevant parts of
        the website.
      </p>
      <p>We may use your personal information to:</p>
      <ul>
        <li>(a) administer the website;</li>
        <li>
          (b) improve your browsing experience by personalising the website
          (including displaying network information collected by Bush Divers;
        </li>
        <li>(c) enable your use of the services available on the website;</li>
        <li>
          (d) send you general communications such notifications and news
          updates
        </li>
        <li>
          (e) deal with enquiries and complaints made by or about you relating
          to the website.
        </li>
      </ul>
      <p>
        We will not without your express consent provide your personal
        information to any third parties for the purpose of direct marketing.
      </p>
      <p>
        We will ensure that any information will be held only as long as is
        necessary to ensure our service runs smoothly.
      </p>
      <p>
        Personal information including your name (first name and last initial);
        usernames for volanta and MSFS multiplayer; and your country of
        residence, is used on the pilot roster and public pilot profiles which
        are available to all visitors to this website.
      </p>

      <h2>Disclosures</h2>
      <p>
        We may disclose information about you to any of our staff team insofar
        as reasonably necessary for the purposes as set out in this privacy
        policy.
      </p>
      <p>In addition, we may disclose information about you:</p>
      <ul>
        <li>(a) to the extent that we are required to do so by law;</li>
        <li>
          (b) in connection with any legal proceedings or prospective legal
          proceedings;
        </li>
        <li>
          (c) in order to establish, exercise or defend our legal rights
          (including providing information to others for the purposes of fraud
          prevention and reducing credit risk); and
        </li>
        <li>
          (d) to the purchaser (or prospective purchaser) of any assets which we
          are (or are contemplating) selling.
        </li>
      </ul>
      <p>
        Except as provided in this privacy policy, we will not provide your
        information to third parties.
      </p>

      <h2>Security</h2>
      <p>
        We will take reasonable technical and organisational precautions to
        prevent the loss, misuse or alteration of your personal information. We
        will store all the personal information you provide on our secure
        password and firewall protected server. Of course, data transmission
        over the internet is inherently insecure, and we cannot guarantee the
        security of data sent over the internet. You are responsible for keeping
        your password and user details confidential.
      </p>

      <h2>Your Rights</h2>
      <p>
        Under the Data Protection Act you have the right to request a copy of
        the personal information that we holds about you and to have any
        inaccuracies corrected. (We charge $10 for information requests and will
        require you to prove your identity with 2 pieces of approved
        photographic identification.) We will use reasonable efforts to supply,
        correct or delete personal information about you on our files.
      </p>

      <h2>Third Party Websites</h2>
      <p>
        The website contains links to other websites. We are not responsible for
        the privacy policies or practices of third party websites.
      </p>
    </article>
  </PublicLayout>
</template>
