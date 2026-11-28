<style>
  .page-header-modern {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    padding: 2.5rem;
    border-radius: 18px;
    margin-bottom: 2rem;
    box-shadow: 0 20px 45px rgba(118, 75, 162, 0.25);
    position: relative;
    overflow: hidden;
  }

  .page-header-modern::after {
    content: '';
    position: absolute;
    top: -40px;
    right: -40px;
    width: 160px;
    height: 160px;
    background: rgba(255, 255, 255, 0.15);
    border-radius: 50%;
  }

  .section-card {
    background: #ffffff;
    border-radius: 18px;
    padding: 2rem;
    box-shadow: 0 20px 40px rgba(15, 23, 42, 0.08);
    margin-bottom: 2rem;
  }

  .action-bar {
    background: #fff;
    border-radius: 15px;
    padding: 1.25rem 1.75rem;
    box-shadow: 0 10px 30px rgba(15, 23, 42, 0.12);
    position: sticky;
    top: 80px;
    z-index: 20;
    margin-bottom: 2rem;
  }

  .action-bar .btn {
    border-radius: 999px;
    font-weight: 600;
  }

  .tab-modern .nav-link {
    border: none;
    font-weight: 600;
    color: #64748b;
    padding: 0.85rem 1.5rem;
    border-radius: 999px;
  }

  .tab-modern .nav-link.active {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: #fff;
    box-shadow: 0 12px 24px rgba(102, 126, 234, 0.3);
  }

  .history-item {
    border-left: 3px solid #cbd5f5;
    padding-left: 1.25rem;
    margin-bottom: 1.5rem;
  }

  .history-item:last-child {
    margin-bottom: 0;
  }

  .history-item h6 {
    font-weight: 700;
    color: #4c1d95;
  }

  .badge-pill {
    border-radius: 999px;
  }

  .logo-cell img {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    object-fit: contain;
    border: 1px solid #e5e7eb;
    background: #f8fafc;
  }

  .logo-cell span {
    font-size: 0.85rem;
  }
</style>

