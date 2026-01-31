# Kniha Jazd 2.0 - Czech/Slovak Vehicle Logbook System

![License](https://img.shields.io/badge/License-MIT-blue.svg)
![Laravel](https://img.shields.io/badge/Laravel-11.*-ff2d20.svg)
![Livewire](https://img.shields.io/badge/Livewire-3.*-ff69b4.svg)

## 🎯 Purpose

Complete Czech and Slovak vehicle logbook management system designed for full compliance with:
- **Czech Republic**: Act No. 16/1993 Coll. (Road Tax Act)  
- **Slovakia**: Act No. 361/2014 Coll. (Motor Vehicle Tax Act)

> "Kniha Jazd" = "Vehicle Logbook" (Czech/Slovak)

## 🚀 Features

### ✅ Tax Compliance
- **Auto-generated PDF/Excel exports** for Czech road tax authority
- **Auto-generated PDF/Excel exports** for Slovak motor vehicle tax authority
- **Business trip invoice generation** with Czech/Slovak VAT compliance
- **GPS tracking validation** to prevent mileage tampering
- **Fuel receipt OCR verification** with fraud detection

### 🚗 Vehicle Management
- **Complete vehicle database** with EU emission standards
- **Environmental stickers tracking** (Czech environmental badges)
- **Insurance and technical inspection reminders**
- **Leasing contract monitoring**
- **Multi-vehicle support** for fleet management

### 👥 Driver & Route Tracking
- **Multiple drivers per vehicle**
- **Czech/Slovak business purpose types:**
  - *Pracovní cesta* (Business trip)
  - *Smíšená cesta* (Mixed business/private)
  - *Soukromá cesta* (Private trip)
  - *Dovolená* (Vacation)
- **GPS coordinate tracking** with Google Maps integration
- **Real-time odometer validation**

### 💾 Fuel & Expenses
- **Fuel receipt scanning** with OCR (Firebase ML)
- **Czech VAT (DPH) handling**
- **Slovak VAT (DPH) handling**  
- **Gas station provider lookup**
- **Expense categorization**
- **Multi-currency support** (CZK, EUR, USD)

### 📊 Reports & Analytics
- **Monthly road tax reports** for Czech authorities
- **Annual motor vehicle tax reports** for Slovak authorities
- **Business trip invoices** with Czech numbering format
- **Fleet efficiency analytics**
- **CO2 emission tracking**
- **Fuel consumption optimization**

## 🏗️ Architecture

```bash
kniha-jazd-2.0/
├── app/
│   ├── Http/
│   │   └── Livewire/        # Livewire 4 components
│   │       ├── Components/
│   │       └── Pages/
│   └── Services/           # Tax compliance services
├── database/
│   ├── migrations/         # Czech/Slovak specific schemas
│   ├── seeders/           # Sample CZ/SK data
│   └── factories/         # Test data generators
├── resources/
│   ├── views/
│   │   └── livewire/      # Czech localized templates
│   └── lang/              # Czech/Slovak translations
└── storage/
    └── templates/          # PDF templates
```

## 🛠️ Quick Start

### Prerequisites
- PHP 8.2+
- PostgreSQL/MariaDB/MySQL
- Laravel 11.x
- Livewire 3.x

### Installation

```bash
# Clone repository
git clone git@github.com:mirec188/knihajazd.git
cd kniha-jazd-2.0

# Install dependencies
composer install
npm install && npm run build

# Environment setup
cp .env.example .env
php artisan key:generate

# Database setup
php artisan migrate
php artisan db:seed --class=DemoSeeder

# Start development server
php artisan serve
```

### Database Configuration

```bash
# For testing with SQLite
DB_CONNECTION=sqlite
DB_DATABASE=:memory:

# For production PostgreSQL
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=kniha_jazd_prod
DB_USERNAME=postgres
DB_PASSWORD=your_password
```

## 📋 Czech/Slovak Tax Specific Features

### Czech Republic (Act 16/1993)
- Road tax calculation based on vehicle weight and emissions
- Business trip categorization with proper Czech forms
- Monthly Collected Road Tax reports
- Czech VAT (21%) handling for business expenses

### Slovakia (Act 361/2014)  
- Motor vehicle tax based on engine displacement and emissions
- Annual Slovak motor vehicle tax declarations
- Slovak VAT (20%) compliance
- EU environmental badges support

### Language Support
- **Czech interface** with proper formal/informal addressing
- **Slovak interface** with dialect variations
- **Localization files** for easy translation
- **Regional date formats** (DD.MM.YYYY)
- **Currency formatting** (1 234,56 CZK)

## 🔐 Security & Compliance

- **GDPR compliant** (EU data protection)
- **Encrypted storage** for sensitive Czech/Slovak tax data
- **Audit trail** for all vehicle and expense changes
- **Driver verification** against Czech/Slovak driving license databases
- **Tamper-proof** GPS tracking and odometer readings

## 📱 Mobile Integration

- **Responsive design** for tablets in vehicles
- **Photo upload** for fuel receipts via camera
- **Offline mode** for rural Czech/Slovak areas
- **GPS integration** with Czech road network

## 🤝 Contributing

1. Fork the repository
2. Create feature branch (`git checkout -b feature/czech-tax-export-fix`)
3. Commit changes (`git commit -am 'Add Czech rental car support'`)
4. Push to branch (`git push origin feature/czech-tax-export-fix`)
5. Create Pull Request

## 📄 License

[MIT License](LICENSE) - Feel free to use for Czech and Slovak vehicle management

## 🆘 Support

- **Czech Tax Authorities**: [www.financnisprava.cz](https://www.financnisprava.cz)
- **Slovak Tax Authorities**: [www.finanacasprava.sr](https://www.finanacasprava.sr)
- **Issues**: [GitHub Issues](https://github.com/mirec188/knihajazd/issues)

---

> **Made with ❤️ in the Czech Republic & Slovakia** for vehicle owners, taxi services, and fleet managers who need reliable tax compliance.