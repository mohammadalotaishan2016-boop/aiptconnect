#!/bin/bash

echo "🔍 Storage Diagnostic Tool"
echo "=========================="
echo ""

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Check 1: Symbolic link
echo "1️⃣ Checking symbolic link..."
if [ -L "public/storage" ]; then
    TARGET=$(readlink -f public/storage)
    echo -e "${GREEN}✅ Symbolic link exists${NC}"
    echo "   Points to: $TARGET"
else
    echo -e "${RED}❌ Symbolic link MISSING${NC}"
fi
echo ""

# Check 2: Storage directory
echo "2️⃣ Checking storage directory..."
if [ -d "storage/app/public/PT_files" ]; then
    echo -e "${GREEN}✅ Directory exists${NC}"
    COUNT=$(ls -1 storage/app/public/PT_files | wc -l)
    echo "   Files in storage: $COUNT"
    ls -lh storage/app/public/PT_files/ | head -10
else
    echo -e "${RED}❌ Directory MISSING${NC}"
fi
echo ""

# Check 3: Public PT_files directory
echo "3️⃣ Checking public/PT_files..."
if [ -d "public/PT_files" ]; then
    echo -e "${YELLOW}⚠️  Old directory exists${NC}"
    COUNT=$(ls -1 public/PT_files 2>/dev/null | wc -l)
    echo "   Files in public: $COUNT"
    ls -lh public/PT_files/ | head -10
else
    echo -e "${YELLOW}⚠️  Old directory not found${NC}"
fi
echo ""

# Check 4: Specific file
echo "4️⃣ Checking for file: 68ff469dbc1d8_128_1.pdf..."
FILE="68ff469dbc1d8_128_1.pdf"

if [ -f "storage/app/public/PT_files/$FILE" ]; then
    echo -e "${GREEN}✅ Found in storage${NC}"
    ls -lh "storage/app/public/PT_files/$FILE"
elif [ -f "public/PT_files/$FILE" ]; then
    echo -e "${YELLOW}⚠️  Found in public (old location)${NC}"
    ls -lh "public/PT_files/$FILE"
    echo ""
    echo "   Run this to copy it:"
    echo "   cp public/PT_files/$FILE storage/app/public/PT_files/"
else
    echo -e "${RED}❌ File NOT FOUND anywhere${NC}"
fi
echo ""

# Check 5: Permissions
echo "5️⃣ Checking permissions..."
if [ -d "storage/app/public/PT_files" ]; then
    PERMS=$(stat -c "%a" storage/app/public/PT_files 2>/dev/null || stat -f "%OLp" storage/app/public/PT_files)
    OWNER=$(stat -c "%U:%G" storage/app/public/PT_files 2>/dev/null || stat -f "%Su:%Sg" storage/app/public/PT_files)
    echo "   Permissions: $PERMS"
    echo "   Owner: $OWNER"
    
    if [ "$PERMS" = "775" ] || [ "$PERMS" = "755" ]; then
        echo -e "${GREEN}✅ Permissions OK${NC}"
    else
        echo -e "${YELLOW}⚠️  Permissions should be 775 or 755${NC}"
    fi
fi
echo ""

# Check 6: Web server access
echo "6️⃣ Testing web server access..."
if [ -f "storage/app/public/PT_files/$FILE" ]; then
    if sudo -u apache cat "storage/app/public/PT_files/$FILE" > /dev/null 2>&1; then
        echo -e "${GREEN}✅ Apache can read file${NC}"
    elif sudo -u www-data cat "storage/app/public/PT_files/$FILE" > /dev/null 2>&1; then
        echo -e "${GREEN}✅ www-data can read file${NC}"
    else
        echo -e "${YELLOW}⚠️  Web server access test skipped (needs sudo)${NC}"
    fi
fi
echo ""

# Recommendations
echo "📋 Recommendations:"
echo "==================="

if [ ! -L "public/storage" ]; then
    echo -e "${RED}→ Run: php artisan storage:link${NC}"
fi

if [ ! -d "storage/app/public/PT_files" ]; then
    echo -e "${RED}→ Run: mkdir -p storage/app/public/PT_files${NC}"
fi

if [ -f "public/PT_files/$FILE" ] && [ ! -f "storage/app/public/PT_files/$FILE" ]; then
    echo -e "${YELLOW}→ Run: cp -r public/PT_files/* storage/app/public/PT_files/${NC}"
fi

if [ -d "storage/app/public/PT_files" ]; then
    echo -e "${YELLOW}→ Run: chmod -R 775 storage/app/public/PT_files${NC}"
    echo -e "${YELLOW}→ Run: chown -R abdallah:www-data storage/app/public/PT_files${NC}"
fi

echo ""
echo "✅ Diagnostic complete!"

