# Amazon SES

LigtSMTP talks to the API of SES over HTTPS, so it also works where the host blocks SMTP.

![Amazon SES settings](../images/amazon-ses.webp)

## In AWS

1. **Verify your domain.** In the SES console, choose a region, create an identity for your domain, and add the DNS records it shows. Wait until it says *Verified*.
2. **Ask for production access.** A new account is in the *sandbox*: it only sends to addresses you verified.
3. **Make a user that can only send.** In IAM, create a user without console access and give it this policy:

   ```json
   {
     "Version": "2012-10-17",
     "Statement": [
       {
         "Effect": "Allow",
         "Action": [ "ses:SendEmail", "ses:SendRawEmail" ],
         "Resource": "*"
       }
     ]
   }
   ```
4. **Create an access key** for that user. AWS shows the secret once.

## In LigtSMTP

| Field | What to fill in |
| --- | --- |
| Region | The region where you verified the domain. Each region has its own identities and sandbox |
| Access key ID | Starts with `AKIA` |
| Secret access key | Encrypted in the database, never shown again |

The *SMTP credentials* that SES can make are something else and don't work here.

## Limits of SES

At most 50 recipients in one email, To, Cc and Bcc together, and 40 MB with attachments.
