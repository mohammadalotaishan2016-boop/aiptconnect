// Diagnostic Script - Add to console or page
console.log('=== MODAL DIAGNOSTIC START ===');

// 1. Check Dependencies
console.log('1. Dependencies Check:');
console.log('   jQuery loaded:', typeof $ !== 'undefined');
console.log('   jQuery version:', typeof $ !== 'undefined' ? $.fn.jquery : 'N/A');
console.log('   Bootstrap loaded:', typeof bootstrap !== 'undefined');
console.log('   Bootstrap Modal:', typeof bootstrap !== 'undefined' && typeof bootstrap.Modal !== 'undefined');

// 2. Check Modal Element
console.log('2. Modal Element Check:');
const modalEl = document.getElementById('clientConfirmationModal');
console.log('   Modal element exists:', modalEl !== null);
if (modalEl) {
    console.log('   Modal classes:', modalEl.className);
    console.log('   Modal visible:', modalEl.style.display !== 'none');
}

// 3. Check Functions
console.log('3. Functions Check:');
console.log('   window.showClientConfirmationModal:', typeof window.showClientConfirmationModal);
console.log('   window.processClientConfirmation:', typeof window.processClientConfirmation);

// 4. Check Buttons
console.log('4. Button Check:');
const buttons = document.querySelectorAll('[data-deadline-id]');
console.log('   Buttons with data-deadline-id:', buttons.length);
buttons.forEach((btn, i) => {
    console.log(`   Button ${i}: ID=${btn.dataset.deadlineId}, onclick=${btn.getAttribute('onclick')}`);
});

// 5. Test Modal Manually
console.log('5. Manual Modal Test:');
window.testClientModal = function(deadlineId) {
    console.log('testClientModal called with ID:', deadlineId);
    try {
        const modal = new bootstrap.Modal(document.getElementById('clientConfirmationModal'));
        modal.show();
        console.log('✓ Modal shown successfully');
        return true;
    } catch (error) {
        console.error('✗ Error:', error.message);
        return false;
    }
};

console.log('=== Run: window.testClientModal(123) to test ===');
console.log('=== MODAL DIAGNOSTIC END ===');
