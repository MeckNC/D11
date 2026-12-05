const LoadingView = () => {
  return (
    <div className="ao-container">
      <div className="ao-inner-container">
        <div className="ao-spinner"></div>
        <div style={{ fontWeight: '500', color: 'var(--ao-gray-800)', fontSize: '16px' }}>
          Loading Acquia Web Governance...
        </div>
      </div>
    </div>
  );
};

export default LoadingView;
