<section class="hero hero-nri">
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <p class="eyebrow eyebrow-gold">For buyers living abroad</p>
      <h1>Buy in Andhra Pradesh without flying down</h1>
      <p class="lead">See the property on a live video call, get every document on WhatsApp or e-mail, and register through someone you trust.</p>
    </div>
    <div class="form-card hero-form" id="enquire">
      <p class="form-title">Book a video walkthrough</p>
      <p class="form-sub">Tell us your time zone in the message. We'll confirm on WhatsApp.</p>
      <?= view('partials/lead_form', ['form_id' => 'nri', 'defaults' => $form_defaults, 'button' => 'Book my walkthrough']) ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap faq-list">
    <h2 class="h2 sec-head">Questions NRIs ask</h2>
    <details class="faq"><summary>Can NRIs buy plots in India?</summary><p>NRIs can generally buy residential and commercial property in India, including residential plots. Agricultural land, plantations and farmhouses are restricted. Please confirm your own case with a legal or tax adviser.</p></details>
    <details class="faq"><summary>Do I need to travel to India?</summary><p>Not necessarily. You can see the property on a video call and review documents remotely. For registration, someone you trust can act for you with a power of attorney.</p></details>
    <details class="faq"><summary>How do I pay?</summary><p>Payments are usually made in rupees through banking channels, often from an NRE or NRO account. Your bank can advise on the details.</p></details>
    <details class="faq"><summary>What time can you call me?</summary><p>Tell us your time zone and preferred time in the form, and we'll fit around it.</p></details>
    <p class="faq-more"><a class="link-arrow" href="<?= url('/properties') ?>">See all properties</a></p>
  </div>
</section>
