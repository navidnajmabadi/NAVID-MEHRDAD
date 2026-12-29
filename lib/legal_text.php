<?php
declare(strict_types=1);

/**
 * Terms of Service and Privacy Policy text, shown by legal.php and in the drop-downs on log in and sign up.
 * Keep it true to how SIPAW works (docs/sdlc/03-architecture.md). Change the date when the text changes.
 */
const RRP_LEGAL_UPDATED = 'December 29, 2026';

function rrp_legal_text(string $doc): void
{
    if ($doc === 'privacy'): ?>
  <div class="key">
    <p><b>In short</b></p>
    <ul>
      <li><b>We never sell your data</b>, and we never share it for advertising. SIPAW has no ads.</li>
      <li>Your chats and your pet’s information are <b>sent encrypted</b> (HTTPS) and kept on a protected server. Passwords are stored only as a secure hash.</li>
      <li><b>We do not read your conversations or your pet’s records.</b> Computers process them only to run SIPAW for you. A person looks only if you ask us to, to fix a problem you reported, or when the law requires it.</li>
      <li>You can delete your account and everything in it at any time in Settings.</li>
    </ul>
  </div>

  <h2>1. What we keep</h2>
  <ul>
    <li><b>Account:</b> the name SIPO calls you, email, password (as a secure hash), country and time zone. If you sign in with Apple or Google, we keep the ID they give us.</li>
    <li><b>Your pets:</b> profile, photos, health notes, vaccines, medicines, lab results, files you upload, routines, meals, walks, weight and expenses.</li>
    <li><b>Chats with SIPO</b> and the short facts SIPO remembers about your pet so it can help you.</li>
    <li><b>Lost mode and QR tags:</b> what you choose to show finders, finder messages, and the approximate area of a lost pet so neighbours can help.</li>
    <li><b>Payments:</b> card numbers go straight to Square and never reach us. We keep the card brand, last 4 digits, receipts and subscription status. If you subscribe in the iPhone app, Apple handles the payment; we receive only the subscription status.</li>
    <li><b>Technical data:</b> push notification tokens, error reports and basic logs that keep the service safe and working.</li>
  </ul>

  <h2>2. How we use it</h2>
  <ul>
    <li>To run SIPAW for you: SIPO’s replies, reminders, health pages, emails and notifications.</li>
    <li>To keep SIPO helpful and safe: an automatic checker reviews SIPO’s own replies, with emails and phone numbers removed first, to find mistakes and improve SIPO.</li>
    <li>To handle payments, support requests, security and the law.</li>
  </ul>
  <p>We do not sell, rent or trade your personal information or your pet’s information, and we do not use it for advertising.</p>

  <h2>3. Services that help us run SIPAW</h2>
  <p>We share only what each service needs to do its job:</p>
  <ul>
    <li><b>OpenAI</b> writes SIPO’s replies and reads files you upload. OpenAI states that data sent through its API is not used to train its models by default.</li>
    <li><b>Square</b> processes card and Apple Pay payments. <b>Apple</b> and <b>Google</b> handle sign-in when you choose them.</li>
    <li><b>Our hosting provider</b> stores the service. An <b>email provider</b> delivers our emails.</li>
    <li><b>Open-Meteo</b> (weather) and <b>OpenStreetMap</b> (maps and addresses) receive an approximate location when you use those features.</li>
  </ul>

  <h2>4. How we protect it</h2>
  <ul>
    <li>Everything between your device and SIPAW is encrypted in transit (HTTPS).</li>
    <li>Only our small team can reach the server, with protected logins.</li>
    <li>No security is perfect. If we ever learn of a breach that affects you, we will tell you without delay.</li>
  </ul>

  <h2>5. How long we keep it, and deleting it</h2>
  <p>We keep your data while your account is open. When you delete your account (Settings → Delete my account), we remove your account, pets, chats, files and records. Copies in backups disappear when those backups are replaced. We may keep payment records as long as tax law requires.</p>

  <h2>6. Your choices and rights</h2>
  <p>You can see and change most of your information in the app. You can ask us for a copy of your data, to correct it or to delete it through the <a class="link" href="support.php">Help page</a>. You can turn off notifications and emails at any time.</p>

  <h2>7. Children</h2>
  <p>SIPAW is not meant for children under 13, and we do not knowingly collect their information.</p>

  <h2>8. Changes</h2>
  <p>If we change this policy in an important way, we will tell you in the app or by email. The date at the top shows the latest version.</p>

<?php else: ?>
  <div class="key">
    <p><b>In short</b></p>
    <ul>
      <li><b>SIPO and SIPAW are AI and can make mistakes.</b> Answers can be wrong or incomplete.</li>
      <li><b>SIPAW is not a veterinarian.</b> SIPO can only say what may be behind a problem. It does not give cures, treatments or medicine. For any health problem, <b>go to your vet</b>. In an emergency, call your vet or an emergency clinic now.</li>
      <li><b>You are responsible for your pet’s care</b> and for the decisions you make. We are not responsible for what happens because of something SIPO or SIPAW said, as far as the law allows.</li>
      <li>Lost mode, QR tags and finder chat <b>help people connect</b>. We cannot promise a lost pet will be found, and we are not responsible for what other people do.</li>
      <li>SIPAW is provided “as is”. Our responsibility is limited as described below.</li>
    </ul>
  </div>

  <h2>1. Using SIPAW</h2>
  <p>By ticking the box when you create an account or log in, you accept these Terms and our <a class="link" href="legal.php?doc=privacy">Privacy Policy</a>. You must be at least 13, and old enough to agree to these Terms where you live. Keep your login safe; you are responsible for what happens in your account.</p>

  <h2>2. SIPO is AI, not a vet</h2>
  <ul>
    <li><b>It can be wrong.</b> SIPO and other parts of SIPAW use artificial intelligence. Answers, possible causes, lab explanations, food amounts, reminders and suggestions can be wrong, incomplete or out of date, even when they sound sure.</li>
    <li><b>Possible causes only.</b> When you describe a health problem, SIPO may tell you what could be behind it. That is general information, not a diagnosis.</li>
    <li><b>No cures or medicine.</b> SIPO does not treat, prescribe, or recommend medicines, doses or home remedies. If an answer ever seems to do so, do not follow it and ask your vet. SIPO can keep and remind you of what your own vet prescribed; check it against the label.</li>
    <li><b>Always go to a vet.</b> See a veterinarian for any health problem. Never delay, skip or change professional care because of something SIPAW said. In an emergency, do not wait for SIPO: call your vet or an emergency clinic.</li>
    <li><b>Your decision, your responsibility.</b> You decide what to do for your pet. To the fullest extent the law allows, NAKILAB is not responsible for decisions made, or care delayed, because of SIPO’s or SIPAW’s answers.</li>
  </ul>

  <h2>3. Reminders and notifications</h2>
  <p>Reminders, notifications and emails depend on your device, your settings and other services, and may arrive late or not at all. They are a help, not a guarantee. You remain responsible for your pet’s medicines, vaccines, food and care.</p>

  <h2>4. Lost pets, QR tags and other people</h2>
  <p>SIPAW only helps owners, finders and neighbours get in touch. We do not search for pets, check who other people are, or take part in your contact with them. We cannot promise a pet will be found or returned. Meet people in safe, public places, and never pay or share private details with someone you do not trust. We are not responsible for the acts, messages or claims of other users or finders.</p>

  <h2>5. Your content</h2>
  <p>You keep ownership of the photos, records and messages you add. You give us permission to store and process them only to run SIPAW for you. Do not upload anything illegal or anything you do not have the right to share, and do not misuse the service, other people or our systems.</p>

  <h2>6. SIPAW Plus, payments and paw coins</h2>
  <ul>
    <li>Some features need SIPAW Plus after the free trial. The price is shown before you pay. A subscription renews automatically each month until you turn off auto-renew or cancel. Cancelling stops the next renewal, and Plus works until the end of the paid month.</li>
    <li>On the website, payments are processed by Square. In the iPhone app, Apple sells and bills the subscription, and you manage it, cancel it or ask for a refund with Apple. Except where the law requires a refund or Apple gives one, payments are not refundable.</li>
    <li>Coupons and paw coins have no cash value, cannot be sold or transferred, and may change or expire.</li>
  </ul>

  <h2>7. Other services and information</h2>
  <p>SIPAW shows information from others, such as weather, maps, vet listings and articles. We do not control them and are not responsible for their accuracy or availability.</p>

  <h2>8. No warranty</h2>
  <p>SIPAW is provided “as is” and “as available”, without warranties of any kind, including that it will be accurate, uninterrupted, error-free or fit for a particular purpose, to the fullest extent the law allows.</p>

  <h2>9. Limit of our responsibility</h2>
  <p>To the fullest extent the law allows, NAKILAB, its founders and team are not liable for any indirect, incidental, special or consequential damages, or for any loss, injury, illness or death of a pet, lost or unreturned pets, wrong or incomplete AI answers, lost data, or the acts of other users, finders, vets or services, arising from or related to SIPAW. Our total liability for any claim is limited to the amount you paid us in the 12 months before the claim, or CAD 50 if you paid nothing. Some places do not allow some of these limits; in those places they apply as far as the law allows.</p>

  <h2>10. Your promise to us</h2>
  <p>You agree to cover NAKILAB and its team against claims, losses and costs (including reasonable legal fees) that come from your content, your misuse of SIPAW, your breaking these Terms, or your dealings with other people through SIPAW.</p>

  <h2>11. Ending your account</h2>
  <p>You can delete your account at any time in Settings. We may suspend or close an account that breaks these Terms or puts others at risk.</p>

  <h2>12. Changes and law</h2>
  <p>We may update these Terms. If a change is important, we will tell you in the app or by email; continuing to use SIPAW means you accept the new Terms. These Terms are governed by the laws of the Province of Ontario and the federal laws of Canada that apply there. Nothing in these Terms takes away rights you have under consumer protection law that cannot be waived.</p>
<?php endif;
}

/** "I accept" box with both texts one tap away. It belongs to the form $formId and also guards the Google button. */
function rrp_terms_box(string $formId, bool $checked = false): void
{
    ?>
<style>
  .terms-box{display:flex;flex-direction:column;gap:8px}
  .terms-box .checkrow{align-items:flex-start;color:var(--text);min-height:44px;padding-top:10px;font-weight:600}
  .terms-box .ai-line{margin:0;font-size:13px;line-height:1.5;font-weight:500;color:var(--text)}
  .terms-box details{border:1.5px solid var(--edge,#EBD9C3);border-radius:14px;background:var(--panel,#fff);overflow:hidden}
  .terms-box summary{min-height:44px;display:flex;align-items:center;justify-content:space-between;padding:0 14px;font-size:14px;font-weight:700;color:var(--text);cursor:pointer;list-style:none}
  .terms-box summary::-webkit-details-marker{display:none}
  .terms-box summary::after{content:"";width:8px;height:8px;margin-left:12px;border-right:2px solid currentColor;border-bottom:2px solid currentColor;transform:translateY(-2px) rotate(45deg)}
  .terms-box details[open] summary::after{transform:translateY(2px) rotate(-135deg)}
  .terms-box .scroll{max-height:300px;overflow-y:auto;-webkit-overflow-scrolling:touch;padding:4px 14px 14px;border-top:1.5px solid var(--edge,#EBD9C3)}
  .terms-box .scroll h2{font-size:15px;margin:14px 0 4px}
  .terms-box .scroll p,.terms-box .scroll li{font-size:14px;line-height:1.5;font-weight:500;color:var(--text);margin:0 0 6px}
  .terms-box .scroll ul{margin:0;padding-left:18px}
  .terms-box .err{color:#B4232A;font-size:13px;margin:0}
</style>
<div class="auth-form terms-box">
  <p class="ai-line"><b>SIPO is AI and can make mistakes. It is not a vet.</b> For any health problem, go to your vet.</p>
  <details><summary>Read the Terms of Service</summary><div class="scroll" tabindex="0" role="region" aria-label="Terms of Service"><p>Last updated <?= RRP_LEGAL_UPDATED ?></p><?php rrp_legal_text('terms'); ?></div></details>
  <details><summary>Read the Privacy Policy</summary><div class="scroll" tabindex="0" role="region" aria-label="Privacy Policy"><p>Last updated <?= RRP_LEGAL_UPDATED ?></p><?php rrp_legal_text('privacy'); ?></div></details>
  <label class="checkrow">
    <input type="checkbox" name="accept_terms" value="1" form="<?= rrp_h($formId) ?>" id="acceptTerms" required <?= $checked ? 'checked' : '' ?> />
    <span>I accept the Terms of Service and the Privacy Policy.</span>
  </label>
  <p class="err" id="termsMsg" role="alert" hidden>Please tick the box to accept the Terms and Privacy Policy first.</p>
</div>
<script>
document.addEventListener('DOMContentLoaded', function(){
  var terms=document.getElementById('acceptTerms'), msg=document.getElementById('termsMsg'), form=document.getElementById(<?= json_encode($formId) ?>);
  function need(e){ if(terms.checked){ return false; } e.preventDefault(); msg.hidden=false; terms.focus(); terms.scrollIntoView({block:'center'}); return true; }
  if(form){ form.addEventListener('submit', need); }
  document.querySelectorAll('.google-btn').forEach(function(a){ a.addEventListener('click', function(e){ if(need(e)) return; var u=a.getAttribute('href'); if(u.indexOf('terms=1')<0){ a.setAttribute('href', u + (u.indexOf('?')<0?'?':'&') + 'terms=1'); } }); });
  terms.addEventListener('change', function(){ if(terms.checked){ msg.hidden=true; } });
});
</script>
<?php
}
