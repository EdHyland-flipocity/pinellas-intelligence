#!/bin/bash
set -e
GREEN='\033[0;32m'; YELLOW='\033[1;33m'; RED='\033[0;31m'; NC='\033[0m'

echo -e "${GREEN}"
echo "╔══════════════════════════════════════════════╗"
echo "║   Pinellas Intelligence Platform — Setup    ║"
echo "╚══════════════════════════════════════════════╝"
echo -e "${NC}"

echo -e "${YELLOW}[1/3] Checking Node.js...${NC}"
if ! command -v node &>/dev/null; then echo -e "${RED}Node.js not found. Install from https://nodejs.org (v18+)${NC}"; exit 1; fi
echo "  ✓ Node.js $(node -v)"

echo -e "${YELLOW}[2/3] Checking PHP...${NC}"
if ! command -v php &>/dev/null; then
    echo -e "${RED}PHP not found.${NC}"
    echo "  Linux: sudo apt install php php-mysql"
    echo "  macOS: brew install php"
    exit 1
fi
if ! php -m | grep -q pdo_mysql; then
    echo -e "${RED}  PHP pdo_mysql extension missing. Linux: sudo apt install php-mysql${NC}"; exit 1
fi
echo "  ✓ PHP $(php -r 'echo PHP_VERSION;') with pdo_mysql"

echo -e "${YELLOW}[3/3] Installing Electron...${NC}"
npm install
if [ -f "node_modules/electron/dist/chrome-sandbox" ]; then
    sudo chown root:root node_modules/electron/dist/chrome-sandbox 2>/dev/null || true
    sudo chmod 4755 node_modules/electron/dist/chrome-sandbox 2>/dev/null || true
fi
echo "  ✓ Electron installed"

echo ""
echo -e "${YELLOW}  ⚠  Configure database credentials:${NC}"
echo "     Edit all www/*/includes/db.php files with your MySQL connection."
echo ""
echo -e "${GREEN}╔══════════════════════════════════════════════╗"
echo "║  Setup complete! Run: npm start             ║"
echo "╚══════════════════════════════════════════════╝${NC}"
