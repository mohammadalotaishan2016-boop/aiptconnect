# 🌍 Country Flags - Visual Guide

## Before vs After

### **BEFORE** ❌
```
Country
-------
🌐 United States
🌐 United Kingdom
🌐 Saudi Arabia
🌐 China
🌐 Egypt
```
*Generic globe icon for all countries*

---

### **AFTER** ✅
```
Country
-------
🇺🇸 United States
🇬🇧 United Kingdom
🇸🇦 Saudi Arabia
🇨🇳 China
🇪🇬 Egypt
```
*Actual country flags with professional styling*

---

## Display Examples

### **Example 1: Passed Deadlines Table**
```
┌──────────┬─────────────┬──────┬─────────────────┬──────────┬─────────────┬──────────┬─────────┐
│ Ref      │ Trademark   │ Logo │ Country         │ Status   │ Deadline    │ Overdue  │ Actions │
├──────────┼─────────────┼──────┼─────────────────┼──────────┼─────────────┼──────────┼─────────┤
│ TM-12345 │ BrandName   │ 📷   │ 🇺🇸 USA         │ Active   │ Jan 15,2025 │ 5 days   │ [View]  │
│ TM-12346 │ MyBrand     │ 📷   │ 🇸🇦 Saudi Arabia│ Pending  │ Jan 10,2025 │ 10 days  │ [View]  │
│ TM-12347 │ TestMark    │ 📷   │ 🇬🇧 UK          │ Review   │ Jan 08,2025 │ 12 days  │ [View]  │
└──────────┴─────────────┴──────┴─────────────────┴──────────┴─────────────┴──────────┴─────────┘
```

### **Example 2: Active Trademark Tickets**
```
┌──────────┬───────────┬──────────┬─────────────┬──────┬─────────────────┬──────────┬─────────┐
│ Ref      │ Procedure │ Applicant│ Trademark   │ Logo │ Country         │ Status   │ Actions │
├──────────┼───────────┼──────────┼─────────────┼──────┼─────────────────┼──────────┼─────────┤
│ TM-10001 │ Register  │ John Doe │ SuperBrand  │ 📷   │ 🇨🇳 China       │ Active   │ [View]  │
│ TM-10002 │ Renewal   │ Jane Co  │ AwesomeTM   │ 📷   │ 🇯🇵 Japan       │ Pending  │ [View]  │
│ TM-10003 │ Filing    │ ABC Corp │ MyLogo      │ 📷   │ 🇦🇪 UAE         │ Review   │ [View]  │
└──────────┴───────────┴──────────┴─────────────┴──────┴─────────────────┴──────────┴─────────┘
```

---

## Flag Display Styles

### **Size & Spacing**
```
┌─────────────────────────────┐
│  🇺🇸  United States         │  ← 24x18px flag, 8px spacing
│                             │
│  [Flag]___[Country Name]    │
│   24px  8px                 │
└─────────────────────────────┘
```

### **Visual Effects**
```
┌──────────────────────────────────┐
│ Standard Display:                │
│ 🇸🇦 Saudi Arabia                 │
│                                  │
│ With Shadow & Border:            │
│ 🇸🇦 Saudi Arabia  (depth effect) │
│ └─┘                              │
│ shadow                           │
└──────────────────────────────────┘
```

### **Hover Effect**
```
Normal State:
🇬🇧 United Kingdom

Hover State:
🇬🇧 United Kingdom
└────────────────┘
  Tooltip: "United Kingdom"
```

---

## Fallback Scenarios

### **Scenario 1: Unknown Country**
```
Database: "XYZ Country"
Mapping:  Not found
Display:  🌐 XYZ Country
```

### **Scenario 2: Missing Country**
```
Database: NULL
Mapping:  N/A
Display:  -
```

### **Scenario 3: Recognized Country**
```
Database: "United States"
Mapping:  'us' ✓
Display:  🇺🇸 United States
```

---

## Regional Examples

### **Middle East Flags**
```
🇸🇦 Saudi Arabia
🇦🇪 United Arab Emirates
🇰🇼 Kuwait
🇧🇭 Bahrain
🇶🇦 Qatar
🇴🇲 Oman
🇯🇴 Jordan
🇱🇧 Lebanon
```

### **European Flags**
```
🇬🇧 United Kingdom
🇫🇷 France
🇩🇪 Germany
🇮🇹 Italy
🇪🇸 Spain
🇳🇱 Netherlands
🇨🇭 Switzerland
🇸🇪 Sweden
```

### **Asian Flags**
```
🇨🇳 China
🇯🇵 Japan
🇰🇷 South Korea
🇮🇳 India
🇸🇬 Singapore
🇹🇭 Thailand
🇻🇳 Vietnam
🇵🇭 Philippines
```

### **American Flags**
```
🇺🇸 United States
🇨🇦 Canada
🇲🇽 Mexico
🇧🇷 Brazil
🇦🇷 Argentina
🇨🇱 Chile
🇨🇴 Colombia
🇵🇪 Peru
```

---

## Responsive Behavior

### **Desktop (1920px)**
```
┌────────────────────────────────────────────────┐
│ Ref      Trademark    Logo  Country    Status │
│ TM-001   BrandX       📷   🇺🇸 USA     Active │
│ TM-002   BrandY       📷   🇸🇦 KSA     Pending│
└────────────────────────────────────────────────┘
        Full width, all columns visible
```

### **Tablet (768px)**
```
┌──────────────────────────────────────┐
│ Ref    Trademark  Country    Status │
│ TM-001 BrandX    🇺🇸 USA     Active │
│ TM-002 BrandY    🇸🇦 KSA     Pending│
└──────────────────────────────────────┘
   Horizontal scroll if needed
```

### **Mobile (375px)**
```
┌────────────────────────┐
│ TM-001               │
│ BrandX               │
│ 🇺🇸 USA              │
│ Active               │
├────────────────────────┤
│ TM-002               │
│ BrandY               │
│ 🇸🇦 Saudi Arabia     │
│ Pending              │
└────────────────────────┘
    Stacked view
```

---

## Color & Style Guide

### **Flag Styling**
```css
Properties:
- Width: 24px
- Height: 18px
- Border Radius: 3px
- Box Shadow: 0 1px 3px rgba(0,0,0,0.2)
- Border: 1px solid rgba(0,0,0,0.1)
- Margin Right: 8px
```

### **Visual Representation**
```
┌─────────────────────────────┐
│                             │
│  ┌──────┐                   │
│  │ 🇺🇸  │← 24x18px           │
│  └──────┘                   │
│   ↑                         │
│   Border & Shadow           │
│                             │
└─────────────────────────────┘
```

---

## DataTables Integration

### **Search Feature**
```
Search: "united"
Results:
- 🇺🇸 United States
- 🇬🇧 United Kingdom
- 🇦🇪 United Arab Emirates
```

### **Sort Feature**
```
Click "Country" column header:

Ascending (A-Z):
🇦🇷 Argentina
🇦🇺 Australia
🇧🇷 Brazil
🇨🇦 Canada
🇨🇳 China

Descending (Z-A):
🇻🇳 Vietnam
🇺🇸 United States
🇹🇭 Thailand
🇸🇬 Singapore
🇸🇦 Saudi Arabia
```

### **Filter Feature**
```
Filter: Country contains "Arab"
Results:
- 🇸🇦 Saudi Arabia
- 🇦🇪 United Arab Emirates
```

---

## Export Formats

### **Excel Export**
```
| Reference | Country      | Status  |
|-----------|--------------|---------|
| TM-001    | 🇺🇸 USA      | Active  |
| TM-002    | 🇸🇦 KSA      | Pending |
```

### **PDF Export**
```
┌──────────┬───────────────┬─────────┐
│ Ref      │ Country       │ Status  │
├──────────┼───────────────┼─────────┤
│ TM-001   │ 🇺🇸 USA       │ Active  │
│ TM-002   │ 🇸🇦 KSA       │ Pending │
└──────────┴───────────────┴─────────┘
```

### **CSV Export**
```csv
Reference,Country,Status
TM-001,"United States",Active
TM-002,"Saudi Arabia",Pending
```

---

## Print View

### **Before Print**
```
Regular Table View:
┌────────────────────────────────┐
│ [Header] [Sidebar] [Content]  │
│                                │
│ TM-001 🇺🇸 USA      Active     │
│ TM-002 🇸🇦 KSA      Pending    │
└────────────────────────────────┘
```

### **After Print**
```
Print-Optimized View:
┌────────────────────────────────┐
│                                │
│ TM-001 🇺🇸 USA      Active     │
│ TM-002 🇸🇦 KSA      Pending    │
│                                │
└────────────────────────────────┘
(Sidebar & unnecessary elements hidden)
```

---

## User Interaction

### **Hover Tooltip**
```
User hovers over flag:
┌───────────────────┐
│ 🇸🇦               │
│  ↑                │
│  └─ Saudi Arabia  │ ← Tooltip appears
└───────────────────┘
```

### **Click Behavior**
```
Current: Display only
Future: Click to filter by country

Example:
User clicks 🇺🇸
→ Shows all USA trademarks
```

---

## Accessibility

### **Screen Readers**
```html
<span class="fi fi-us" 
      title="United States"
      aria-label="United States flag"></span>
<span>United States</span>
```

Screen reader announces:
"United States flag, United States"

---

## Code Example

### **HTML Output**
```html
<td class="country-cell">
  <span class="fi fi-us country-flag" 
        title="United States"></span>
  <span class="country-name">United States</span>
</td>
```

### **Rendered Output**
```
🇺🇸 United States
```

### **CSS Styling**
```css
.fi {
  background-size: contain;
  background-position: center;
  background-repeat: no-repeat;
}

.fi-us {
  background-image: url('flags/us.svg');
}
```

---

## Quick Reference

### **Flag Classes**
```
fi fi-us  → 🇺🇸 United States
fi fi-gb  → 🇬🇧 United Kingdom
fi fi-sa  → 🇸🇦 Saudi Arabia
fi fi-ae  → 🇦🇪 UAE
fi fi-cn  → 🇨🇳 China
fi fi-jp  → 🇯🇵 Japan
fi fi-de  → 🇩🇪 Germany
fi fi-fr  → 🇫🇷 France
fi fi-eg  → 🇪🇬 Egypt
fi fi-in  → 🇮🇳 India
```

### **Common Mappings**
```
"United States" → us
"United Kingdom" → gb
"Saudi Arabia" → sa
"United Arab Emirates" → ae
"China" → cn
"Egypt" → eg
```

---

## Testing Scenarios

### **Test 1: Normal Display**
```
✓ Input: "United States"
✓ Expected: 🇺🇸 United States
✓ Actual: 🇺🇸 United States
✓ Pass
```

### **Test 2: Unknown Country**
```
✓ Input: "Unknown Country"
✓ Expected: 🌐 Unknown Country
✓ Actual: 🌐 Unknown Country
✓ Pass
```

### **Test 3: Missing Country**
```
✓ Input: null
✓ Expected: -
✓ Actual: -
✓ Pass
```

### **Test 4: Alternate Names**
```
✓ Input: "USA"
✓ Expected: 🇺🇸 USA
✓ Actual: 🇺🇸 USA
✓ Pass
```

---

## 🎉 Summary

**Visual Enhancement Complete!**

- ✅ Professional flag icons
- ✅ Consistent styling
- ✅ Responsive design
- ✅ Tooltip support
- ✅ Fallback handling
- ✅ Export compatible
- ✅ Print optimized
- ✅ Screen reader friendly

**Result: A modern, international-looking dashboard!** 🌍

---

**Last Updated**: October 15, 2025  
**Version**: 1.0.0  
**Status**: ✅ Production Ready

