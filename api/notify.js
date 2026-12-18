// DEPRECATED: This old Twilio-based Vercel function is no longer used by the website.
// Reservation notifications are handled by api/reservations.php via the PHP backend.
// Kept only for reference/backwards compatibility; do not configure or deploy it.
//
// Vercel serverless function: sends an automatic WhatsApp notification to the owner.
// Add these environment variables in Vercel -> Project -> Settings -> Environment Variables:
//   TWILIO_ACCOUNT_SID=ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
//   TWILIO_AUTH_TOKEN=your_auth_token
//   TWILIO_WHATSAPP_FROM=whatsapp:+14155238886   (or your approved WhatsApp number)
//   OWNER_WHATSAPP_TO=whatsapp:+212651360373

module.exports = async function handler(req, res) {
  res.setHeader("Content-Type", "application/json");

  if (req.method !== "POST") {
    return res.status(405).json({ ok: false, error: "Method not allowed" });
  }

  const data = typeof req.body === "string" ? JSON.parse(req.body || "{}") : (req.body || {});

  // Simple honeypot: real users never fill this hidden field.
  if (data.botcheck) return res.status(200).json({ ok: true, skipped: true });

  const name = String(data.name || "").slice(0, 80);
  const phone = String(data.phone || "").slice(0, 40);
  const email = String(data.email || "").slice(0, 120);
  const ref = String(data.ref || "").slice(0, 40);
  const date = String(data.date || "").slice(0, 80);
  const time = String(data.time || "").slice(0, 20);
  const guests = String(data.guests || "").slice(0, 20);

  if (!name || !phone || !email || !date || !time) {
    return res.status(400).json({ ok: false, error: "Missing reservation details" });
  }

  const sid = process.env.TWILIO_ACCOUNT_SID;
  const token = process.env.TWILIO_AUTH_TOKEN;
  const from = process.env.TWILIO_WHATSAPP_FROM;
  const to = process.env.OWNER_WHATSAPP_TO || "whatsapp:+212651360373";

  if (!sid || !token || !from) {
    return res.status(503).json({ ok: false, error: "WhatsApp is not configured" });
  }

  const body =
    `New Darna reservation\n` +
    `Ref: ${ref}\n` +
    `Name: ${name}\n` +
    `Phone: ${phone}\n` +
    `Email: ${email}\n` +
    `Date: ${date}\n` +
    `Time: ${time}\n` +
    `Guests: ${guests}`;

  try {
    const auth = Buffer.from(`${sid}:${token}`).toString("base64");
    const response = await fetch(
      `https://api.twilio.com/2010-04-01/Accounts/${encodeURIComponent(sid)}/Messages.json`,
      {
        method: "POST",
        headers: {
          Authorization: `Basic ${auth}`,
          "Content-Type": "application/x-www-form-urlencoded"
        },
        body: new URLSearchParams({ From: from, To: to, Body: body })
      }
    );

    const result = await response.json().catch(() => ({}));
    if (!response.ok) {
      console.error("Twilio error:", result);
      return res.status(502).json({ ok: false, error: result.message || "WhatsApp send failed" });
    }

    return res.status(200).json({ ok: true, sid: result.sid });
  } catch (err) {
    console.error("WhatsApp notification failed:", err);
    return res.status(500).json({ ok: false, error: "WhatsApp send failed" });
  }
};
