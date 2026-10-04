# Contributing to balXim

Thank you for your interest in contributing to **balXim**! We welcome bug fixes, documentation improvements, architectural proposals, and new feature implementations.

---

## 🛠️ Development Setup

1. **Fork and Clone**
   ```bash
   git clone https://github.com/your-username/balXim.git
   cd balXim
   ```

2. **Install Dependencies**
   ```bash
   composer install
   npm install
   ```

3. **Configure Environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Run Migrations & Seed Database**
   ```bash
   php artisan migrate --seed
   ```

5. **Build Assets**
   ```bash
   npm run build
   # or for development
   npm run dev
   ```

---

## 🧪 Testing & Code Standards

Before opening a pull request, ensure all tests pass and code style complies with our standards:

### Code Formatting
This project uses **Laravel Pint**:
```bash
vendor/bin/pint
```

### Running Tests
Execute the automated test suite using PHPUnit / Pest:
```bash
php artisan test --compact
```
All existing tests must pass before a pull request can be merged.

---

## 🌿 Branching & Git Conventions

- Create a feature branch off `main`:
  ```bash
  git checkout -b feature/your-feature-name
  # or
  git checkout -b fix/issue-description
  ```
- Use conventional commit messages:
  - `feat: add automated speed limit throttling for expired subscribers`
  - `fix: resolve OLT trap timestamp parsing error`
  - `docs: update MikroTik RouterOS API setup guide`
  - `refactor: optimize subscriber matrix filter queries`

---

## 🛡️ Security

If you discover a security vulnerability, please do NOT create a public issue. Follow the instructions outlined in [SECURITY.md](SECURITY.md).

---

## 📄 License

By contributing to balXim, you agree that your contributions will be licensed under the [MIT License](LICENSE).
