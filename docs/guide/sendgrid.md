# SendGrid

LigtSMTP talks to the API of SendGrid over HTTPS, so it also works where the host blocks SMTP.

![SendGrid settings](../images/sendgrid.webp)

1. **Authenticate your domain** in SendGrid, under Settings > Sender Authentication, with the DNS records it shows.
2. **Create an API key** under Settings > API Keys. Choose *Restricted Access* and give only **Mail Send**. SendGrid shows the key once.
3. Fill in the key in LigtSMTP. It is encrypted in the database and never shown again.

**Region:** choose *EU* only with the key of an EU subuser. Every other key needs *Global*, or SendGrid refuses it.

## Good to know

- SendGrid can change the links in your emails to count clicks, also the link to set a new password. You decide that in SendGrid, under Settings > Tracking.
- An email needs at least one address in To, and can have at most 1,000 recipients and 30 MB.
