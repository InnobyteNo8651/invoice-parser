# Invoice Parser

Ce projet est une application Symfony qui permet de parser des fichiers de type JSON et CSV contenant des informations sur des factures. Les données extraites sont ensuite mises à jour dans la base de données via des requêtes SQL.

---

## Stack

- PHP 8.2 + Symfony 6.4
- Doctrine ORM 3.x + PostgreSQL 15
- PHPUnit 9.6
- Docker (PHP-FPM + PostgreSQL)

---

## Architecture (DDD)

```
src/
├── Application/
│   └── Command/ParseInvoiceFile/
│       ├── ParseInvoiceFileCommand.php   # Commande CQRS — porte le chemin du fichier
│       ├── ParseInvoiceFileHandler.php   # Orchestration : parse → valide → upsert
│       └── ParseInvoiceResult.php        # Compteurs inserted / updated / skipped + erreurs
│
├── Domain/
│   ├── Entity/
│   │   └── Invoice.php                           # Entité Doctrine (name, amount, currency, date)
│   ├── Parser/
│   │   ├── InvoiceParserInterface.php            # supports() + parse()
│   │   └── InvoiceParserRegistryInterface.php    # getParser(filePath)
│   └── Repository/
│       └── InvoiceRepositoryInterface.php        # create / update / flush / findByNameAndDate
│
└── Infrastructure/
    ├── Console/
    │   └── ParseInvoicesCommand.php       # Commande CLI app:parse-invoices
    ├── Logger/
    │   └── InvoiceLogger.php              # var/log/invoice.log
    ├── Parser/
    │   ├── InvoiceParserRegistry.php      # Itère les parsers, retourne le premier qui supporte le fichier
    │   ├── Csv/
    │   │   ├── AbstractCsvInvoiceParser.php   # Logique CSV commune (supports + parse)
    │   │   ├── Cid1CsvInvoiceParser.php       # Client 1 — TSV, sans header
    │   │   └── Cid2CsvInvoiceParser.php       # Client 2 — CSV virgule, avec header
    │   ├── Json/
    │   │   ├── AbstractJsonInvoiceParser.php  # Logique JSON commune
    │   │   ├── Cid1JsonInvoiceParser.php      # Client 1 — champs FR
    │   │   └── Cid4JsonInvoiceParser.php      # Client 4 — champs mixtes
    └── Repository/
        └── InvoiceRepository.php          # Implémentation Doctrine
```

---

## Pattern Registry

`InvoiceParserRegistry` itère tous les parsers et délègue la sélection à chacun via `supports()`.
Chaque parser sait lui-même s'il prend en charge le fichier, en vérifiant l'extension **et** l'identifiant client dans le nom.

```
invoices_20260607100102_cid_1.csv
                        └─────┘└──┘
                         client  ext
                            │
                            ▼
             Cid1CsvInvoiceParser::supports()  ✔
             Cid2CsvInvoiceParser::supports()  ✘
             Cid1JsonInvoiceParser::supports() ✘
             ...
```

**Un même client peut avoir plusieurs formats.** La clé de sélection est `extension + cid_x`, pas juste le client.
`cid_1` avec un CSV → `Cid1CsvInvoiceParser`. `cid_1` avec un JSON → `Cid1JsonInvoiceParser`. Les deux parsers coexistent sans conflit :

```
invoices_xxx_cid_1.csv  →  Cid1CsvInvoiceParser::supports()  ✔  (csv  + cid_1)
                           Cid1JsonInvoiceParser::supports()  ✘  (json ≠ csv)

invoices_xxx_cid_1.json →  Cid1CsvInvoiceParser::supports()  ✘  (csv  ≠ json)
                           Cid1JsonInvoiceParser::supports()  ✔  (json + cid_1)
```

**Format de nom de fichier attendu :**

```
invoices_{datetime}_cid_{id}.{ext}
```

**Upsert** — clé unique `name + date`. Les lignes existantes sont mises à jour (`amount`, `currency`). Les doublons dans le même fichier sont détectés en mémoire via `$invoiceCache` avant le `flush()`.

---

## Format des fichiers

Exemples :
```
data/invoices_20260607120101_cid_1.csv
data/invoices_20260607120201_cid_1.json
data/invoices_20260607120301_cid_4.json
data/invoices_20260607120401_cid_2.csv
```

---

## Commandes Make

| Commande | Description |
|----------|-------------|
| `make up` | Démarrer les containers |
| `make start` | Rebuilder et démarrer les containers |
| `make down` | Arrêter les containers |
| `make app-bash` | Ouvrir un shell dans le container |
| `make cc` | Vider le cache Symfony |
| `make migrate` | Appliquer les migrations |
| `make parse` | Parser tous les fichiers `data/invoices_*` |
| `make install` | Installer les dépendances Composer |
| `make update` | Mettre à jour les dépendances Composer |
| `make test` | Lancer les tests unitaires |

---

## Installation

```bash
# 1. Clone le projet dans le répertoire local
git clone https://github.com/InnobyteNo8651/invoice-parser.git
cd invoice-parser

# 2. Aller sur la branche
git switch refactor/code-quality-improvements

# 3. Démarrer les containers
make start

# 4. Installer les dépendances
make install

# 5. Appliquer toutes les migrations
make migrate
```

---

## Migrations

### `Version20250203171333` — Table initiale

Crée la table `invoice` avec les colonnes de base :

| Colonne    | Type               |
|------------|--------------------|
| `id`       | INT (séquence)     |
| `name`     | VARCHAR(255)       |
| `amount`   | DOUBLE PRECISION   |
| `currency` | VARCHAR(255)       |

### `Version20260607091233` — Ajout de `date` + correction `currency`

- Réduit `currency` de VARCHAR(255) à **VARCHAR(3)** (format ISO 4217 : EUR, USD…)
- Ajoute la colonne **`date DATE NOT NULL`** (mappée en `DateTimeImmutable` via Doctrine)

> **Note :** si la table contient déjà des données au moment d'appliquer cette migration,
> les lignes existantes reçoivent `CURRENT_DATE` comme valeur par défaut temporaire.
> Il faut vider la table et réimporter les fichiers pour avoir les bonnes dates.

---

## Utilisation

```bash
# Tous les fichiers du dossier data/
make parse

# Un ou plusieurs fichiers spécifiques
make app-bash
php bin/console app:parse-invoices data/invoices_20260607120101_cid_1.csv data/invoices_20260607120201_cid_1.json
```

Sortie exemple :
```
Processing: data/invoices_20260607120101_cid_1.csv
 Inserted: 8, Updated: 2, Skipped: 0

 [OK] Done — inserted: 8, updated: 2, skipped: 0.
```

Les erreurs sont affichées en console et loggées dans `var/log/invoice.log`.

---

## Ajouter un nouveau client

Il suffit de créer **une seule classe**. Symfony la détecte automatiquement via `_instanceof` dans `services.yaml`.

### Client CSV (ex: cid_5)

```php
// src/Infrastructure/Parser/Csv/Cid5CsvInvoiceParser.php
final class Cid5CsvInvoiceParser extends AbstractCsvInvoiceParser
{
    protected function supportsClient(string $filePath): bool
    {
        return str_contains(basename($filePath), 'cid_5');
    }

    public function getSeparator(): string { return ';'; }
    public function getColumns(): array { return ['name', 'amount', 'currency', 'date']; }
    public function getPositions(): array { return [0, 1, 2, 3]; }
    public function hasHeader(): bool { return true; }
}
```

### Client JSON (ex: cid_6)

```php
// src/Infrastructure/Parser/Json/Cid6JsonInvoiceParser.php
final class Cid6JsonInvoiceParser extends AbstractJsonInvoiceParser
{
    protected function supportsClient(string $filePath): bool
    {
        return str_contains(basename($filePath), 'cid_6');
    }

    public function getFieldMap(): array
    {
        return ['name' => 'full_name', 'amount' => 'total', 'currency' => 'cur', 'date' => 'invoice_date'];
    }
}
```

---

## Ajouter un nouveau format de fichier

Pour un format inédit (ex: XML), créer **deux fichiers**. Symfony les détecte automatiquement via `_instanceof` sur `InvoiceParserInterface`.

### 1 — Classe abstraite

```php
// src/Infrastructure/Parser/Xml/AbstractXmlInvoiceParser.php
abstract class AbstractXmlInvoiceParser implements InvoiceParserInterface
{
    abstract protected function supportsClient(string $filePath): bool;
    abstract public function getFieldMap(): array;

    public function supports(string $filePath): bool
    {
        return pathinfo($filePath, PATHINFO_EXTENSION) === 'xml'
            && $this->supportsClient($filePath);
    }

    public function parse(string $filePath): array
    {
        // lire le fichier, instancier SimpleXMLElement,
        // itérer les nœuds enfants, retourner Invoice[]|Throwable[]
    }
}
```

### 2 — Parser concret (ex: cid_7)

```php
// src/Infrastructure/Parser/Xml/Cid7XmlInvoiceParser.php
final class Cid7XmlInvoiceParser extends AbstractXmlInvoiceParser
{
    protected function supportsClient(string $filePath): bool
    {
        return str_contains(basename($filePath), 'cid_7');
    }

    public function getFieldMap(): array
    {
        return ['name' => 'ClientName', 'amount' => 'Total', 'currency' => 'Currency', 'date' => 'InvoiceDate'];
    }
}
```

---

## Tests

```bash
make test
```

```
OK (3 tests, 8 assertions)
```

Seule la couche **Domain** est couverte — c'est la priorité : logique métier pure, sans dépendances externes.

| Suite | Fichier | Ce qui est testé |
|-------|---------|-----------------|
| `InvoiceTest` | `tests/Unit/Domain/Entity/InvoiceTest.php` | Constructeur, getters, `updateAmountAndCurrency` |

---

## Améliorations possibles

### Fonctionnel
- [ ] **Type monétaire** — remplacer `float $amount` par un Value Object `Money` (stockage en centimes `int`) pour éviter les erreurs d'arrondi des flottants
- [ ] **Unicité** — ajouter une contrainte d'unicité en base sur `name + date` pour garantir l'intégrité
- [ ] **Format date** — détecter automatiquement le format de date (FR/EN) et insérer correctement dans la colonne date

### Fichiers volumineux
- [ ] **Streaming** — lire les fichiers ligne par ligne au lieu de tout charger en mémoire (`SplFileObject` pour CSV, JSONL pour JSON)
- [ ] **Batch flush** — appeler `flush()` + `clear()` toutes les N lignes pour libérer la mémoire Doctrine
- [ ] **Traitement async** — intégrer Symfony Messenger pour traiter les fichiers en arrière-plan

### Tests
- [ ] **Tests unitaires** — `ParseInvoiceResultTest`, `ParseInvoiceFileHandlerTest`, parsers CSV/JSON
- [ ] **Tests d'intégration** — upsert réel sur base de données, contrainte d'unicité
- [ ] **Tests fonctionnels** — commande CLI end-to-end

### Infrastructure
- [ ] **Rotation des logs** — limiter la taille du fichier `invoice.log`
- [ ] **Chemin du log configurable** — extraire en paramètre Symfony
- [ ] **Barre de progression** — afficher une `ProgressBar` Symfony pour les gros fichiers
- [ ] **Rapport d'erreurs** — exporter les lignes en erreur dans un fichier CSV séparé

### Outillage & CI/CD
- [ ] **Pipeline CI/CD** — GitHub Actions
- [ ] **CS Fixer** — PHP CS Fixer pour enforcer le style de code
- [ ] **Variables d'environnement** — séparer les configs `local` / `dev` / `preprod` / `prod`
- [ ] **Planification** — cron job ou Symfony Scheduler pour automatiser le parsing

### Sécurité
- [ ] **Chiffrement des données sensibles** — chiffrer les champs sensibles en base (`name`…) via DoctrineEncryptBundle ou solution custom
- [ ] **Secrets** — ne jamais committer les credentials (`DATABASE_URL`…)
- [ ] **Permissions fichiers** — restreindre l'accès aux fichiers à parser (dossier dédié, utilisateur dédié)
