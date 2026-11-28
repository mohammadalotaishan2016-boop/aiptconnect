# 📸 Litigation Requirements Edit - UI Preview Guide

## 🎯 What You'll See

When you visit: `http://127.0.0.1:8000/litigation/requirments/edit/4`

---

## 🎨 Visual Elements

### **1. Page Header**
```
┌─────────────────────────────────────────────────────────┐
│  📝 Edit Requirement           [🎓 Page Tutorial]       │
│  Home › Requirements › Edit Requirement                 │
└─────────────────────────────────────────────────────────┘
```
- Purple edit icon next to title
- Teal tutorial button in top-right
- Clickable breadcrumb trail

### **2. Main Card**
```
╔═══════════════════════════════════════════════════════╗
║  🎨 Purple Gradient Header                            ║
║  📋 Edit Requirement Details                          ║
║  Update requirement information, procedure...         ║
╠═══════════════════════════════════════════════════════╣
║                                                        ║
║  📄 Requirement Description                           ║
║  ┌─────────────────────────────────────────────────┐ ║
║  │  Rich Text Editor                               │ ║
║  │  (350px tall, full toolbar)                     │ ║
║  └─────────────────────────────────────────────────┘ ║
║                                                        ║
║  ⚙️  Procedure & Country Assignment                   ║
║  [📋 Procedure ▼]      [🌍 Country ▼]               ║
║                                                        ║
║          [💾 Update Requirement]  [❌ Cancel]         ║
║                                                        ║
╚═══════════════════════════════════════════════════════╝
```

---

## 🎨 Color Scheme

### **Primary Colors**
- **Header:** Purple gradient (light to dark purple)
- **Buttons:** Same purple gradient
- **Accents:** Purple icons and borders
- **Sections:** Light gray background

### **Interactive States**

#### **Normal State**
- White card with shadow
- Gray borders on inputs
- Purple section borders

#### **Hover State**
- Card lifts slightly
- Buttons lift with stronger shadow
- Borders turn purple

#### **Focus State**
- Input borders turn purple
- Purple glow appears around field
- Clear visual indicator

---

## 📱 Responsive Behavior

### **Desktop (>768px)**
```
┌──────────────────────────────────────┐
│  [Procedure Dropdown]  [Country]     │
│  (50% width each)                    │
└──────────────────────────────────────┘
[Update Button] [Cancel Button]
(Side by side)
```

### **Mobile (<768px)**
```
┌──────────────────────────┐
│  [Procedure Dropdown]    │
│  (Full width)            │
└──────────────────────────┘
┌──────────────────────────┐
│  [Country Dropdown]      │
│  (Full width)            │
└──────────────────────────┘
┌──────────────────────────┐
│  [Update Button]         │
│  (Full width)            │
└──────────────────────────┘
┌──────────────────────────┐
│  [Cancel Button]         │
│  (Full width)            │
└──────────────────────────┘
```

---

## 🖱️ Interactive Elements

### **1. Summernote Editor**
**Features Visible:**
- Style dropdown (Normal, Heading 1-6)
- Bold, Italic, Underline buttons
- Font name selector
- Font size selector
- Text color picker
- Lists (bullet & numbered)
- Table insertion
- Link insertion
- Picture upload
- Fullscreen button
- Code view
- Help button

**Size:** 350px tall, full width

### **2. Select2 Dropdowns**
**Features:**
- Search functionality
- Keyboard navigation
- Clear button (x)
- Arrow indicator
- Hover highlight
- Selected item highlight

**Style:**
- Rounded corners
- Purple focus border
- White background
- 48px height

### **3. Buttons**

#### **Update Button**
```
┌─────────────────────────────┐
│  💾 Update Requirement      │  ← Purple gradient
└─────────────────────────────┘  ← Shadow effect
        ↑ Hover: Lifts up
```

#### **Cancel Button**
```
┌─────────────────────────────┐
│  ❌ Cancel                   │  ← White with border
└─────────────────────────────┘  ← Hover: Light gray
```

---

## ✨ Animations

### **Page Load**
1. Card fades in
2. Elements slide into place
3. Smooth, professional entrance

### **Hover Effects**
```
Normal → Hover
Card:    shadow-small → shadow-large + lift
Button:  flat → shadow + lift (-2px)
Input:   gray-border → purple-border + glow
```

### **Click/Submit**
```
Button Text:  "Update Requirement"
      ↓
Loading:      "Updating..." + spinner
      ↓
Button:       Disabled + opacity reduced
```

---

## 📐 Spacing & Layout

### **Padding**
- Card body: 30px
- Form sections: 25px
- Inputs: 12px 15px
- Buttons: 14px 40px

### **Margins**
- Between sections: 25px
- Between elements: 15px
- Button group gap: 15px

### **Border Radius**
- Card: 15px
- Inputs: 8px
- Buttons: 10px
- Section borders: 12px

---

## 🎯 Key Visual Features

### **1. Section Headers**
```
[Icon] Section Title
───────────────────────
```
- Icon on left (purple)
- Bold title text
- Separator line below

### **2. Form Labels**
```
[Icon] Label Text
────────────────
```
- Small icon before text
- Bold font weight
- Dark gray color

### **3. Error Messages**
```
┌─────────────────────────────────────┐
│  ⚠️ Whoops! There were problems:    │
│  • Error message 1                  │
│  • Error message 2                  │
└─────────────────────────────────────┘
```
- Red background
- Red left border
- Warning icon
- Bullet list of errors

---

## 🎨 Typography

### **Font Sizes**
- Page Title: 1.75rem (28px)
- Card Title: 1.75rem (28px)
- Section Title: 1.1rem (17.6px)
- Labels: 0.95rem (15.2px)
- Body Text: 0.95rem (15.2px)
- Subtitle: 0.95rem (15.2px)

### **Font Weights**
- Titles: 700 (Bold)
- Section Headers: 600 (Semi-bold)
- Labels: 600 (Semi-bold)
- Body: 400 (Regular)
- Buttons: 600 (Semi-bold)

---

## 🌈 Shadow Effects

### **Card Shadows**
```
Normal:   0 8px 30px rgba(0, 0, 0, 0.12)
Hover:    0 12px 40px rgba(0, 0, 0, 0.15)
```

### **Button Shadows**
```
Normal:   0 4px 15px rgba(102, 126, 234, 0.3)
Hover:    0 6px 20px rgba(102, 126, 234, 0.4)
```

### **Input Focus**
```
Focus:    0 0 0 3px rgba(102, 126, 234, 0.1)
```

---

## 📱 Responsive Breakpoints

### **Desktop**
- Width: > 768px
- 2-column layout
- Spacious padding
- Horizontal buttons

### **Tablet**
- Width: 768px
- 1-column layout
- Medium padding
- Adjusted spacing

### **Mobile**
- Width: < 768px
- Full width elements
- Compact padding
- Vertical buttons
- Touch-friendly

---

## ✅ What Should Work

### **Interactions**
- [x] Summernote typing and formatting
- [x] Dropdown searching
- [x] Button hover effects
- [x] Form submission
- [x] Validation display
- [x] Tutorial button click
- [x] Cancel navigation
- [x] Breadcrumb clicks

### **Visual Feedback**
- [x] Hover state changes
- [x] Focus state indicators
- [x] Loading spinner on submit
- [x] Button disabled state
- [x] Error message display
- [x] Smooth transitions

---

## 🎓 Tutorial Button

When clicked, shows:

**Step 1:** Highlights Summernote editor
```
┌─────────────────────────────────┐
│  Requirement Description        │
│  Use this rich text editor...   │
└─────────────────────────────────┘
```

**Step 2:** Highlights dropdown selects
```
┌─────────────────────────────────┐
│  Procedure & Country Selection  │
│  Select the relevant...         │
└─────────────────────────────────┘
```

**Step 3:** Highlights update button
```
┌─────────────────────────────────┐
│  Update Button                  │
│  Click this button to save...   │
└─────────────────────────────────┘
```

---

## 🚀 Access Instructions

### **URL**
```
http://127.0.0.1:8000/litigation/requirments/edit/4
```

### **Navigation Path**
1. Go to Litigation module
2. Click "Requirements" in sidebar
3. Click "Edit" button on any requirement
4. Or use direct URL with requirement ID

---

## 💡 Tips for Testing

1. **Try hovering** over all interactive elements
2. **Click** into form fields to see focus states
3. **Resize** browser to test responsiveness
4. **Submit** form to see loading state
5. **Click tutorial** button for guided tour
6. **Test validation** by submitting empty form

---

## 🎯 Expected Experience

### **First Impression**
- "Wow, this looks professional!"
- Clean, modern design
- Clear hierarchy
- Easy to understand

### **Using the Form**
- Intuitive field placement
- Clear labels and icons
- Helpful visual feedback
- Smooth interactions

### **Submitting**
- Clear call-to-action button
- Loading feedback
- Prevented double-submission
- Easy cancellation

---

**Enjoy the new, beautiful UI! 🎉**

