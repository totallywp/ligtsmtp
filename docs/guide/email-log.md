# Email log

Switch it on under **Features**. It is off at first.

![The Features page](../images/features.webp)

From then on, every email WordPress sends is in the list, whichever connection you use.

![The email log](../images/email-log.webp)

"Sent by" is the plugin or theme that sent the email. You can search in recipients and subjects, and show only what failed.

Click an email to see everything about it: headers, names of attachments, the connection, and the ID that the service gave it. With that ID you can find the email at Amazon SES or SendGrid.

![One email](../images/email.webp)

When it was not sent, the reason is at the top.

![An email that failed](../images/email-failed.webp)

## What "Sent" means

That the mail server accepted the email. The log does not know whether it arrived, bounced or was opened.

## Settings

![Settings of the log](../images/email-log-settings.webp)

- **Also keep the text of emails** is off. Without it you can't read an email or send it again. Think before you switch it on: emails can hold private things, such as a link to set a new password, and every administrator can then read them.
- **Delete after** is 30 days. Use 0 to keep everything.

## Sending again

**Send again** sends the same email to the same people, also those in Cc and Bcc. It is a new line in the log. It is only there when the text was kept and the email had no attachments, which are never kept.
