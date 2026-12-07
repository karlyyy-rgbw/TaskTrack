# Publish TaskTrack on Render with Aiven for MySQL

Render serves the PHP website. Aiven stores the accounts and assignments in MySQL. The repository includes the Dockerfile and Render Blueprint. For a new Aiven MySQL service, the entry plan is Developer at US$5/month. Aiven closed new free MySQL signups on November 6, 2026. Remaining free MySQL services retire December 21, 2026. Render's Free web service can serve the app and may take about a minute to wake after 15 idle minutes. [Aiven MySQL plans](https://aiven.io/free-mysql-database-retired), [Aiven retirement dates](https://aiven.io/docs/products/mysql/howto/mysql-free-tier-migration-options), [Render Free limits](https://render.com/docs/free).

## 1. Push the app to GitHub

Create an empty **private** repository on GitHub named `TaskTrack`. Open the TaskTrack folder in VS Code and run this in the PowerShell terminal. Replace `YOUR-USERNAME` with your GitHub username. Sign in to GitHub if Git prompts you. [Adding an existing project to GitHub](https://docs.github.com/en/migrations/importing-source-code/using-the-command-line-to-import-source-code/adding-locally-hosted-code-to-github).

```powershell
git remote add origin https://github.com/YOUR-USERNAME/TaskTrack.git
git push -u origin main
```

The local configuration, PEM files, and `.env` files are excluded from Git. Store the Aiven application password in Render's dashboard.

## 2. Set up the database in Aiven

1. Open the [Aiven Console](https://console.aiven.io/). In your project, choose **Services → Create service → MySQL**, select the **Developer** plan, and create the service.
2. When the service is **Running**, open **Overview**. Save the host and port, and download its project CA certificate. Save the certificate as `aiven-ca.pem` in Downloads. Use the `avnadmin` password only for this setup.
3. Open **Databases** in the service's **Connect** section and create a database named `tasktrack`.
4. In **Connect → Users**, add a service user named `tasktrack_app`. Choose **Custom privileges** and leave the privilege selection empty. Copy this user's generated password for Render. The SQL below grants it access to the TaskTrack tables. [Create an Aiven MySQL service](https://aiven.io/docs/products/mysql/get-started), [Create an Aiven database](https://aiven.io/docs/products/mysql/howto/create-database), [Manage Aiven service users](https://aiven.io/docs/products/mysql/howto/manage-service-users).

From the TaskTrack folder in PowerShell, run the installed MySQL client. Replace `YOUR-AIVEN-HOST` and `YOUR-AIVEN-PORT` with the values from Aiven. The client prompts for the `avnadmin` password. `VERIFY_IDENTITY` verifies both the Aiven certificate chain and the host name. [Aiven TLS certificate requirements](https://aiven.io/docs/platform/concepts/tls-ssl-certificates).

```powershell
$ca = Join-Path $env:USERPROFILE 'Downloads/aiven-ca.pem'
& 'C:/Program Files/MySQL/MySQL Server 8.0/bin/mysql.exe' `
  '--host=YOUR-AIVEN-HOST' '--port=YOUR-AIVEN-PORT' --user=avnadmin --password `
  --ssl-mode=VERIFY_IDENTITY "--ssl-ca=$ca" --database=tasktrack
```

At the `mysql>` prompt, import the schema, grant access, and verify the tables exist. This creates an empty hosted database.

```sql
SOURCE database/schema.sql;
GRANT SELECT, INSERT ON tasktrack.users TO 'tasktrack_app'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON tasktrack.assignments TO 'tasktrack_app'@'%';
SHOW TABLES;
```

The last command shows `assignments` and `users`.

## 3. Deploy on Render

1. Open the [Render dashboard](https://dashboard.render.com/) and choose **New → Blueprint**. Connect GitHub, select `TaskTrack`, and choose the `main` branch. Render reads `render.yaml` from the repository root. Review the Free web service and select **Deploy Blueprint** after filling in the values below. [Connect a Render Blueprint](https://render.com/docs/infrastructure-as-code#setup).

   | Render variable | Value |
   |---|---|
   | `TASKTRACK_DB_HOST` | Hostname displayed in Aiven |
   | `TASKTRACK_DB_PORT` | Port displayed in Aiven |
   | `TASKTRACK_DB_USER` | `tasktrack_app` |
   | `TASKTRACK_DB_PASSWORD` | Password for `tasktrack_app` |

   The Blueprint supplies `TASKTRACK_DB_NAME=tasktrack`.

2. Open the `tasktrack` web service, then **Environment → Secret Files → Add File**. Set the file name to `aiven-ca.pem` and paste the full contents of the Aiven CA certificate, including the BEGIN and END lines. Choose **Save and deploy**. The app reads it at `/etc/secrets/aiven-ca.pem`. [Render secret files](https://render.com/docs/configure-environment-variables#secret-files).
3. When the deploy is live, open the HTTPS address shown by Render. Create a student account, sign in, add a test assignment, then log out and back in to check that it persists. Render handles the public HTTPS connection and TaskTrack sets secure session cookies on Render. [Render web service networking](https://render.com/docs/web-services#connecting-from-the-public-internet).

If the site loads but signup reports temporary unavailability, check the host, port, `tasktrack_app` grants, and the exact secret-file name. If you enabled an IP filter on Aiven, include the Render service's outbound ranges. A Render restart can expire login sessions, while Aiven retains the assignments. [Render outbound IP ranges](https://render.com/docs/outbound-ip-addresses), [Render Free service limits](https://render.com/docs/free).

If Apache cannot read the CA secret file, add an environment variable called `TASKTRACK_DB_SSL_CA_PEM` in Render. Paste the full Aiven CA certificate, including the BEGIN and END lines, directly into the value field. The application uses that certificate for the verified database connection when the variable is set. Apply the change with **Save and deploy**. [Render environment variables](https://render.com/docs/configure-environment-variables).

The PHP and Chromium checks passed locally against MySQL 8.4 over TLS. The first Docker build and hosted registration test run through your Render account. [Local verification](final-test-report.md#render-and-aiven-preparation).
