# Reusable Components Documentation

## Overview
This directory contains reusable UI components for the admin panel management pages.

## Components

### 1. SidebarPanel
A slide-in panel that appears from the right side of the screen, used for editing forms.

**Props:**
- `isOpen` (boolean): Controls panel visibility
- `onClose` (function): Callback when panel should close
- `title` (string): Panel header title
- `children` (ReactNode): Form content to display
- `onSave` (function): Callback when Save button is clicked

**Example Usage:**
```jsx
import SidebarPanel from './components/SidebarPanel'

const [isPanelOpen, setIsPanelOpen] = useState(false)
const [selectedItem, setSelectedItem] = useState(null)

<SidebarPanel
  isOpen={isPanelOpen}
  onClose={() => setIsPanelOpen(false)}
  title="Edit Item"
  onSave={handleSave}
>
  <div className="form-group">
    <label>Name</label>
    <input
      type="text"
      value={selectedItem?.name}
      onChange={(e) => handleInputChange('name', e.target.value)}
    />
  </div>
</SidebarPanel>
```

### 2. ConfirmationModal
A centered modal dialog for confirming actions (save, delete, etc.)

**Props:**
- `isOpen` (boolean): Controls modal visibility
- `onClose` (function): Callback to close modal
- `onConfirm` (function): Callback when user confirms action
- `title` (string): Modal title (default: "Confirm Action")
- `message` (string): Confirmation message to display
- `confirmText` (string): Text for confirm button (default: "Confirm")
- `cancelText` (string): Text for cancel button (default: "Cancel")
- `type` (string): Visual style - "default", "danger", or "success"

**Example Usage:**
```jsx
import ConfirmationModal from './components/ConfirmationModal'

const [modalConfig, setModalConfig] = useState({
  isOpen: false,
  type: 'default',
  title: '',
  message: '',
  onConfirm: null
})

// For save confirmation
const handleSave = () => {
  setModalConfig({
    isOpen: true,
    type: 'success',
    title: 'Save Changes?',
    message: 'Are you sure you want to save these changes?',
    onConfirm: () => {
      // Save logic here
      closeModal()
    }
  })
}

// For delete confirmation
const handleDelete = (item) => {
  setModalConfig({
    isOpen: true,
    type: 'danger',
    title: 'Delete Item',
    message: `Are you sure you want to delete "${item.name}"?`,
    onConfirm: () => {
      // Delete logic here
      closeModal()
    }
  })
}

<ConfirmationModal
  isOpen={modalConfig.isOpen}
  onClose={closeModal}
  onConfirm={modalConfig.onConfirm}
  title={modalConfig.title}
  message={modalConfig.message}
  type={modalConfig.type}
  confirmText={modalConfig.type === 'danger' ? 'Delete' : 'Save'}
/>
```

## Styling
Both components come with their own CSS files:
- `SidebarPanel.css` - Styles for the slide-in panel
- `ConfirmationModal.css` - Styles for the confirmation modal

The styles include:
- Smooth animations
- Responsive design for mobile devices
- Overlay backdrop with click-to-close
- Modern, clean appearance matching the admin panel design

## Integration Pattern

The typical integration pattern for management pages:

1. **State Management:**
```jsx
const [isPanelOpen, setIsPanelOpen] = useState(false)
const [selectedItem, setSelectedItem] = useState(null)
const [modalConfig, setModalConfig] = useState({
  isOpen: false,
  type: 'default',
  title: '',
  message: '',
  onConfirm: null
})
```

2. **Edit Handler:**
```jsx
const handleEdit = (item) => {
  setSelectedItem(item)
  setIsPanelOpen(true)
}
```

3. **Save Handler:**
```jsx
const handleSave = () => {
  setModalConfig({
    isOpen: true,
    type: 'success',
    title: 'Save Changes?',
    message: 'Are you sure you want to save these changes?',
    onConfirm: () => {
      // API call or save logic
      closeModal()
      setIsPanelOpen(false)
    }
  })
}
```

4. **Delete Handler:**
```jsx
const handleDelete = (item) => {
  setModalConfig({
    isOpen: true,
    type: 'danger',
    title: 'Delete Item',
    message: `Are you sure you want to delete "${item.name}"?`,
    onConfirm: () => {
      // API call or delete logic
      closeModal()
    }
  })
}
```

## Already Implemented In:
- CharityMgmt.jsx
- UserMgmt.jsx
- VendorMgmt.jsx

All three management pages now use these reusable components for consistent user experience.
