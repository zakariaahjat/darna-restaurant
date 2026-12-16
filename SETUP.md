# Darna reservation notifications

## 1. Owner email (already configured)
Reservations are sent to the email linked to the Web3Forms access key in `index.html`.

In Web3Forms dashboard (`https://app.web3forms.com`):
- Add your Vercel domain under **Form → Settings → Allowed Domains**
- Check inbox/spam after a test reservation

## 2. Automatic WhatsApp to owner
The site calls `/api/notify`, a Vercel serverless function that sends a WhatsApp message through Twilio.

Add these environment variables in **Vercel → Project → Settings → Environment Variables**:

```text
TWILIO_ACCOUNT_SID=ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
TWILIO_AUTH_TOKEN=your_auth_token
TWILIO_WHATSAPP_FROM=whatsapp:+14155238886
OWNER_WHATSAPP_TO=whatsapp:+212651360373
```

Then redeploy Vercel.

### Testing with Twilio WhatsApp Sandbox
1. Open Twilio Console → Messaging → Try it out → WhatsApp sandbox
2. From the owner phone, send the sandbox join code to the sandbox number
3. Use the sandbox number in `TWILIO_WHATSAPP_FROM`

For production sending, use an approved WhatsApp number/template instead of the sandbox.

## 3. Confirmation email to the client
Web3Forms **Auto Response / Autoresponder is a Pro feature**.

If you have Web3Forms Pro:
1. Open `https://app.web3forms.com`
2. Go to your form → **Settings → Autoresponder**
3. Enable it
4. Subject: `Your Darna reservation`
5. Intro text: `Thank you. We received your reservation request and will confirm shortly.`
6. Enable **Show copy of submission**
7. Add your logo URL: `https://YOUR-SITE.vercel.app/darna-logo.png`

If you are on the free plan, this cannot be enabled from code. Use another email service (for example Resend) or upgrade Web3Forms.
