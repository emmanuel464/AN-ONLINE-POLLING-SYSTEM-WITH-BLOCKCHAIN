/**
 * BLOCKCHAIN ↔ DATABASE ID SYNC HELPER
 * 
 * Run this in your browser console to:
 * 1. Check if database and blockchain candidate IDs are in sync
 * 2. See what the next candidate ID should be
 * 3. Verify candidates are consistent
 * 
 * Usage: Just paste this entire script into your browser console (F12)
 */

console.log('🔗 BLOCKCHAIN ↔ DATABASE ID SYNC CHECKER');
console.log('==========================================\n');

(async () => {
  try {
    // Get contract candidate count
    const contractCount = await contract.methods.candidateCount().call();
    console.log('📊 Contract candidate count:', contractCount);
    
    // Get database info
    const response = await fetch('/api/sync_candidate_ids.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ contract_candidate_count: contractCount })
    });
    
    const syncInfo = await response.json();
    
    if (syncInfo.success) {
      console.log('\n📈 DATABASE STATUS:');
      console.log('  Max DB ID:', syncInfo.current_db_max_id);
      console.log('  Next ID to assign:', syncInfo.next_candidate_id);
      console.log('  In sync?', syncInfo.in_sync ? '✅ YES' : '❌ NO - OUT OF SYNC!');
      
      console.log('\n📋 CANDIDATES IN CONTRACT:');
      for (let i = 1; i <= contractCount; i++) {
        const c = await contract.methods.candidates(i).call();
        const pos = await contract.methods.candidateToPosition(i).call();
        console.log(`  ID ${i}: ${c.name1} (${pos})`);
      }
      
      if (!syncInfo.in_sync) {
        console.warn('\n⚠️ WARNING: Database and blockchain are out of sync!');
        console.warn('   This means candidate IDs won\'t match. Fix this by:');
        console.warn('   1. Delete candidates from database that aren\'t in the contract');
        console.warn('   2. Or add missing candidates to the contract');
      } else {
        console.log('\n✅ All good! Database and blockchain IDs are synchronized.');
      }
    } else {
      console.error('❌ Error:', syncInfo.error);
    }
  } catch (error) {
    console.error('❌ Error:', error);
  }
})();

// Export a helper to get next ID
window.getNextCandidateId = async function() {
  const response = await fetch('/api/sync_candidate_ids.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ 
      contract_candidate_count: await contract.methods.candidateCount().call()
    })
  });
  const data = await response.json();
  return data.next_candidate_id;
};

console.log('\n💡 Tip: Run getNextCandidateId() to get the next ID to use');
