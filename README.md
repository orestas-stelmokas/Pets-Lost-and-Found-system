# Gyvūnų paieškos ir radimo sistema

KTU universitetinis projektas dingusių ir rastų gyvūnų skelbimams. Naudotojai gali ieškoti skelbimų, susisiekti su jų autoriais, o kontrolieriai gali informuoti autorius apie galimus sutapimus.

## Technologijos

PHP 8.2, MySQL 8.4, HTML, CSS, JavaScript, Bootstrap 5, Apache, Docker Compose ir phpMyAdmin. PHP priekinio valdiklio failas `index.php` perduoda užklausas maršrutizatoriui `router.php`. Puslapių adresai pateikiami be `.php` galūnės. Bootstrap failai laikomi projekte, todėl naršyklei nereikia išorinio CDN.

## Funkcijos ir rolės

| Rolė | Galimybės |
| --- | --- |
| Svečias | Peržiūri aktyvius skelbimus, ieško pagal pavadinimą ar aprašymą ir filtruoja pagal tipą, rūšį bei vietą. Gali registruotis ir prisijungti. |
| Registruotas naudotojas | Redaguoja paskyrą, susirašinėja ir gauna pranešimus apie sutapimus. Gavęs leidimą, kuria ir redaguoja savo skelbimus. Gali pašalinti savo skelbimus. |
| Kontrolierius | Gali naudotis registruoto naudotojo funkcijomis, peržiūrėti skelbimų būsenas ir peržiūrų skaičių, pašalinti netinkamus aktyvius skelbimus bei informuoti autorius apie galimus sutapimus. |
| Administratorius | Turi kontrolieriaus prieigą, valdo naudotojų paskyras ir roles, blokuoja ir atblokuoja paskyras bei suteikia arba atšaukia publikavimo leidimą. |

- Skelbime nurodomi gyvūno rūšis, lytis, amžius, vieta, aprašymas ir pasirinktinai nuotrauka bei galiojimo data. Galiojimo data imtinė pagal Lietuvos laiką. Atidarius viešą skelbimą, skaičiuojama peržiūra.
- Registruotam naudotojui taikomas 20 išsiųstų žinučių limitas per kalendorinę dieną pagal `Europe/Vilnius` laiką. Kontrolieriui ir administratoriui limitas netaikomas.
- Puslapyje `/matches` lyginami aktyvūs dingusių ir rastų gyvūnų skelbimai. Rūšies pavadinimas lyginamas nepaisant raidžių dydžio ir kraštinių tarpų. Turi sutapti žinoma lytis ir tikslus žinomas amžius mėnesiais. Paspaudus **Informuoti autorius**, abu autoriai mato pranešimą puslapyje `/messages`. Apie tą pačią skelbimų porą pranešama vieną kartą.

## Paleidimas su Docker

Reikia veikiančios Docker aplinkos ir Docker Compose papildinio. Pirmą kartą nukopijuokite konfigūracijos pavyzdį projekto kataloge.

```bash
cp .env.example .env
```

Jei jau turite `.env`, naudokite esamas reikšmes. Naujam diegimui `.env` faile nustatykite duomenų bazės parametrus.

| Kintamasis | Paskirtis |
| --- | --- |
| `DB_NAME` | Duomenų bazės pavadinimas. Pavyzdyje `gyvunu_paieska`. |
| `DB_USER` | MySQL naudotojas, kurį naudoja programa. |
| `DB_PASSWORD` | Programos MySQL naudotojo slaptažodis. |
| `DB_ROOT_PASSWORD` | MySQL administratoriaus slaptažodis. |

```bash
docker compose up -d --build
docker compose ps
```

- Svetainė pasiekiama adresu [http://localhost:8000](http://localhost:8000).
- phpMyAdmin pasiekiamas adresu [http://localhost:8080](http://localhost:8080). Prisijunkite naudodami `DB_USER` ir `DB_PASSWORD`.

MySQL duomenys saugomi `db_data` tome. Pirmą kartą paleidžiant su tuščiu tomu, MySQL sukuria lenteles ir pradines demonstracines paskyras iš `gyvunu_paieska.sql`. `gyvunu_paieska_dump.sql` yra pasirinktinis demonstracinių duomenų eksportas, kurį galima importuoti per phpMyAdmin į atskirą demonstracinę bazę, kurioje jau sukurta schema. Įkeltos nuotraukos saugomos projekto `uploads/` kataloge.

Jei naujoje demonstracinėje bazėje nežinote pradinės paskyros `Administratorius` slaptažodžio, pasirinkite savo ir paleiskite šią užklausą phpMyAdmin kortelėje **SQL**. Pavyzdinę reikšmę pakeiskite slaptažodžiu iš bent keturių lotyniškų raidžių ar skaitmenų.

```sql
UPDATE users
SET password = SUBSTRING(SHA2('PasirinktasSlaptazodis', 256), 6, 32)
WHERE username = 'Administratorius' AND userlevel = 9;
```

Prisijungę atverkite **Naudotojų valdymas** ir suteikite publikavimo leidimą demonstracijai naudojamoms paskyroms.

## Esamos duomenų bazės migracija

Pirmiausia padarykite duomenų bazės atsarginę kopiją per phpMyAdmin (**Eksportuoti**). Paleiskite MySQL su esama `.env` konfigūracija ir pritaikykite migraciją.

```bash
docker compose up -d --wait mysql
docker compose exec -T mysql sh -c 'exec mysql --default-character-set=utf8mb4 -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' \
  < migrations/001_skelbimu_sutapimai.sql
docker compose up -d --build
```

Tą patį failą galite importuoti per phpMyAdmin, pasirinkę esamą projekto duomenų bazę. Migracija sukuria `skelbimu_sutapimas` lentelę. Ją galima paleisti pakartotinai. Išsaugokite esamą `db_data` tomą bei `uploads/` katalogą.
