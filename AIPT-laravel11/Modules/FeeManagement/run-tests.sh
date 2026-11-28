#!/bin/bash

# FeeManagement Module Test Runner
# This script runs all tests for the FeeManagement module

echo "╔═══════════════════════════════════════════════════════╗"
echo "║   Fee Management Module - Test Suite Runner          ║"
echo "╚═══════════════════════════════════════════════════════╝"
echo ""

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Check if we're in the right directory
if [ ! -f "artisan" ]; then
    echo -e "${RED}Error: Please run this script from the Laravel root directory${NC}"
    exit 1
fi

echo -e "${YELLOW}Preparing test environment...${NC}"

# Clear caches
php artisan cache:clear > /dev/null 2>&1
php artisan config:clear > /dev/null 2>&1
php artisan view:clear > /dev/null 2>&1

echo -e "${GREEN}✓ Caches cleared${NC}"
echo ""

# Run tests
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo -e "${YELLOW}Running Unit Tests...${NC}"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"

php artisan test Modules/FeeManagement/Tests/Unit --testdox

echo ""
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo -e "${YELLOW}Running Feature Tests...${NC}"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"

php artisan test Modules/FeeManagement/Tests/Feature --testdox

echo ""
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo -e "${YELLOW}Running All Tests with Summary...${NC}"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"

php artisan test Modules/FeeManagement/Tests

echo ""
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo -e "${GREEN}Test execution completed!${NC}"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""
echo "To run specific tests:"
echo "  - Unit tests only:     php artisan test Modules/FeeManagement/Tests/Unit"
echo "  - Feature tests only:  php artisan test Modules/FeeManagement/Tests/Feature"
echo "  - Specific test file:  php artisan test Modules/FeeManagement/Tests/Unit/FeeCategoryTest.php"
echo "  - With coverage:       php artisan test --coverage Modules/FeeManagement/Tests"
echo ""








