# PRIMONIZER BAJAJI — Phase 1

## Phase 1 access
- Abiria na madereva wanaingia bila kujisajili. Mfumo hutengeneza utambulisho wa kifaa (device token).
- Welcome page ina chaguo la Abiria/Mteja au Dereva.
- Phase 2 registration/login haijawezeshwa; inaweza kuongezwa baadaye bila kubadilisha ride API contract.

## Driver Work Mode and matching
- Dereva huingia Work Mode kwa kuwasha location na kuthibitisha GPS accuracy ya mita 100 au chini.
- Work Mode hudumu saa 24 tangu kuanzishwa; baada ya hapo dereva huondolewa Online. Ili kuanza siku nyingine, zima kisha washa Work Mode tena.
- Maombi yanaonyeshwa kwa madereva walio Online wenye GPS hai (dakika 3 zilizopita), accuracy <=100m na umbali wa hadi km 5 kutoka pickup.
- Dereva anaweza kukubali au kukataa ombi. Kukataa kunaliondoa kwenye orodha ya dereva huyo pekee.
- Push notifications zinatumwa kwa madereva walio subscribed na walio ndani ya km 5. Uwasilishaji halisi unategemea VAPID keys, ruhusa ya browser, HTTPS na uwezo wa browser/OS.

## Ride history
- Abiria ndiye anayethibitisha kuwa amepata bajaji. Ombi hubadilishwa kuwa completed badala ya kufutwa.
- Booking na historia vinabaki kwenye database.

## Admin
- Admin dashboard: `/admin.php`.
- Admin anaweza kuona accounts, kurekodi malipo na kuona audit logs.
- Malipo yanayorekodiwa ni kumbukumbu za malipo yaliyofanyika nje ya mfumo; hakuna payment gateway iliyounganishwa.
- Admin account ya kwanza hutengenezwa kiotomatiki na `api/admin.php` ikiwa hakuna akaunti yoyote yenye role `admin`. Kama unahitaji kuunda tena kwa mkono, import `database/admin-account.sql` kupitia phpMyAdmin.
- Username ya muda: `BC-ADMIN-001`. Badilisha password baada ya kuingia kwa mara ya kwanza.
- Admin SQL ina hash ya password ya muda. Usisambaze faili hiyo kwa watu wasiopaswa kupata dashboard.

## Database
Schema mpya iko `database/bajajiconnect.sql`. API pia hutengeneza tables za audit/payment/declines na kuongeza columns zinazokosekana kwa migration ya hatua kwa hatua.

## Deployment
- PR changes must pass the Validate PRIMONIZER BAJAJI workflow.
- Deployment to InfinityFree is only triggered by pushes to `main`. Check the deployment workflow result before treating the live website as updated.
- Configure database credentials and VAPID secrets on the hosting/GitHub Actions environment. Never commit `api/db-config.php`, private VAPID keys or FTP credentials.
