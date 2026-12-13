import { useState, useEffect } from "react";
import { Link, useNavigate } from "react-router-dom";
import { getDashboard, getDownloadUrl, logout, auth } from "../api/products.js";
import {
  FiPackage, FiKey, FiDownload, FiMonitor, FiCalendar,
  FiLogOut, FiCopy, FiCheckCircle, FiClock, FiAlertCircle,
  FiShoppingCart, FiUser
} from "react-icons/fi";

export default function DashboardPage() {
  const navigate     = useNavigate();
  const user         = auth.getUser();
  const [data, setData]       = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError]     = useState("");
  const [copiedId, setCopiedId] = useState(null);
  const [downloading, setDownloading] = useState(null);

  useEffect(() => {
    if (!auth.isLoggedIn()) {
      navigate("/auth", { state: { from: "/dashboard" } });
      return;
    }
    getDashboard()
      .then(setData)
      .catch(err => {
        if (err.message?.includes("Authentication") || err.message?.includes("401")) {
          auth.clearSession();
          navigate("/auth", { state: { from: "/dashboard" } });
        } else {
          setError("Could not load dashboard. Please refresh.");
        }
      })
      .finally(() => setLoading(false));
  }, []);

  function handleLogout() {
    logout();
    navigate("/");
  }

  async function copyKey(key, id) {
    try {
      await navigator.clipboard.writeText(key);
      setCopiedId(id);
      setTimeout(() => setCopiedId(null), 2000);
    } catch {}
  }

  async function handleDownload(licenseId, productName) {
    setDownloading(licenseId);
    try {
      const res = await getDownloadUrl(licenseId);
      window.open(res.download_url, "_blank", "noopener");
    } catch (err) {
      alert(err.message || "Download not available.");
    } finally {
      setDownloading(null);
    }
  }

  if (loading) return (
    <div className="flex min-h-[60vh] items-center justify-center">
      <div className="relative h-14 w-14">
        <div className="absolute inset-0 rounded-full border-2 border-brand-blue/20" />
        <div className="absolute inset-0 animate-spin rounded-full border-2 border-transparent border-t-brand-blue" />
      </div>
    </div>
  );

  if (error) return (
    <div className="container-x py-24 text-center">
      <p className="text-red-400">{error}</p>
    </div>
  );

  const purchases = data?.purchases || [];

  return (
    <div className="container-x py-16">
      {/* Header */}
      <div className="mb-10 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <span className="mb-2 inline-flex items-center gap-2 rounded-full border border-brand-purple/30 bg-brand-purple/10 px-3 py-1 text-xs font-semibold uppercase tracking-widest text-brand-purple">
            <FiUser size={11} /> My Dashboard
          </span>
          <h1 className="text-3xl font-bold text-white mt-1">
            Hello, {user?.name?.split(" ")[0] || "there"} 👋
          </h1>
          <p className="text-muted text-sm mt-1">{user?.email}</p>
        </div>
        <div className="flex items-center gap-3">
          <Link
            to="/products"
            className="flex items-center gap-2 rounded-xl border border-line px-4 py-2 text-sm text-muted hover:border-brand-purple/40 hover:text-white transition-all"
          >
            <FiShoppingCart size={14} /> Browse Products
          </Link>
          <button
            onClick={handleLogout}
            className="flex items-center gap-2 rounded-xl border border-red-500/20 bg-red-500/10 px-4 py-2 text-sm text-red-400 hover:bg-red-500/20 transition-all"
          >
            <FiLogOut size={14} /> Sign Out
          </button>
        </div>
      </div>

      {/* Stats bar */}
      <div className="mb-10 grid grid-cols-2 gap-4 sm:grid-cols-3">
        <StatCard icon={<FiPackage />} label="Products Owned" value={purchases.length} />
        <StatCard icon={<FiKey />} label="Active Licenses" value={purchases.filter(p => p.license_status === "active").length} />
        <StatCard icon={<FiClock />} label="Inactive Keys" value={purchases.filter(p => p.license_status === "inactive").length} />
      </div>

      {/* Purchases */}
      {purchases.length === 0 ? (
        <div className="rounded-2xl border border-line bg-card p-16 text-center">
          <FiShoppingCart size={48} className="mx-auto text-muted opacity-30 mb-4" />
          <h2 className="text-lg font-semibold text-white mb-2">No purchases yet</h2>
          <p className="text-muted text-sm mb-6">When you buy a product, it will appear here with your license key and download link.</p>
          <Link
            to="/products"
            className="inline-flex items-center gap-2 rounded-xl bg-brand-purple px-5 py-2.5 text-sm font-bold text-white hover:bg-brand-purple/90 transition-all"
          >
            <FiShoppingCart size={14} /> Shop Now
          </Link>
        </div>
      ) : (
        <div className="space-y-5">
          {purchases.map(purchase => (
            <PurchaseCard
              key={purchase.order_id}
              purchase={purchase}
              copiedId={copiedId}
              onCopy={copyKey}
              downloading={downloading}
              onDownload={handleDownload}
            />
          ))}
        </div>
      )}
    </div>
  );
}

function StatCard({ icon, label, value }) {
  return (
    <div className="rounded-2xl border border-line bg-card p-5 flex items-center gap-4">
      <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-purple/15 text-brand-purple">
        {icon}
      </span>
      <div>
        <div className="text-2xl font-bold text-white">{value}</div>
        <div className="text-xs text-muted">{label}</div>
      </div>
    </div>
  );
}

function PurchaseCard({ purchase, copiedId, onCopy, downloading, onDownload }) {
  const { product, license_key, license_id, license_status, order_id, amount, currency, purchased_at } = purchase;
  const statusColor = {
    active:   "text-green-400 bg-green-500/10 border-green-500/20",
    inactive: "text-yellow-400 bg-yellow-500/10 border-yellow-500/20",
    revoked:  "text-red-400 bg-red-500/10 border-red-500/20",
  }[license_status] || "text-muted";

  const StatusIcon = {
    active:   FiCheckCircle,
    inactive: FiClock,
    revoked:  FiAlertCircle,
  }[license_status] || FiClock;

  return (
    <div className="rounded-2xl border border-line bg-card overflow-hidden transition-all hover:border-brand-purple/30">
      {/* Top row */}
      <div className="flex flex-col gap-4 p-6 sm:flex-row sm:items-center sm:justify-between">
        {/* Product info */}
        <div className="flex gap-4 items-start">
          <div className="h-14 w-14 shrink-0 rounded-xl overflow-hidden bg-ink-700 border border-line">
            {product?.thumbnail ? (
              <img src={product.thumbnail} alt={product?.title} className="h-full w-full object-cover" />
            ) : (
              <div className="flex h-full items-center justify-center text-muted">
                <FiPackage size={22} className="opacity-30" />
              </div>
            )}
          </div>
          <div>
            <h3 className="font-bold text-white text-base leading-tight">
              {product?.title || "Unknown Product"}
            </h3>
            <div className="mt-1 flex flex-wrap gap-3 text-xs text-muted">
              {product?.version && <span>v{product.version}</span>}
              {product?.platform && <span className="flex items-center gap-1"><FiMonitor size={10} />{product.platform}</span>}
              <span className="flex items-center gap-1">
                <FiCalendar size={10} />
                {new Date(purchased_at).toLocaleDateString("en-IN", { day: "numeric", month: "short", year: "numeric" })}
              </span>
              <span>Order #{order_id}</span>
              <span className="font-semibold text-white">₹{amount?.toFixed(2)}</span>
            </div>
          </div>
        </div>

        {/* Status badge */}
        <span className={`inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold ${statusColor}`}>
          <StatusIcon size={12} />
          {license_status === "active" ? "Active" : license_status === "inactive" ? "Not Activated" : "Revoked"}
        </span>
      </div>

      {/* License Key */}
      {license_key && (
        <div className="border-t border-line px-6 py-4 bg-ink-700/40">
          <p className="text-xs font-semibold uppercase tracking-widest text-muted mb-2 flex items-center gap-1.5">
            <FiKey size={11} /> Your License Key
          </p>
          <div className="flex items-center gap-3">
            <code className="flex-1 rounded-xl border border-brand-purple/20 bg-ink px-4 py-2.5 font-mono text-sm tracking-widest text-brand-purple overflow-x-auto whitespace-nowrap">
              {license_key}
            </code>
            <button
              onClick={() => onCopy(license_key, license_id)}
              className="shrink-0 flex items-center gap-1.5 rounded-xl border border-line px-3 py-2.5 text-xs text-muted hover:border-brand-purple/40 hover:text-white transition-all"
              title="Copy license key"
            >
              {copiedId === license_id ? (
                <><FiCheckCircle size={13} className="text-green-400" /> Copied!</>
              ) : (
                <><FiCopy size={13} /> Copy</>
              )}
            </button>
          </div>

          {license_status === "inactive" && (
            <p className="mt-2 text-xs text-yellow-400/80">
              ⚠ Enter this key in the software to activate it on your device.
            </p>
          )}
          {license_status === "active" && (
            <p className="mt-2 text-xs text-green-400/80 flex items-center gap-1">
              <FiCheckCircle size={11} /> License is active on your device.
            </p>
          )}
        </div>
      )}

      {/* Download button */}
      {license_id && product?.download_url !== '' && (
        <div className="border-t border-line px-6 py-4 flex items-center justify-between gap-4">
          <p className="text-xs text-muted">
            Download and install to activate your license.
          </p>
          <button
            onClick={() => onDownload(license_id, product?.title)}
            disabled={downloading === license_id}
            className="shrink-0 flex items-center gap-2 rounded-xl bg-brand-purple/10 border border-brand-purple/30 px-4 py-2 text-sm font-semibold text-brand-purple hover:bg-brand-purple/20 transition-all disabled:opacity-60"
          >
            {downloading === license_id ? (
              <div className="h-4 w-4 rounded-full border-2 border-brand-purple/30 border-t-brand-purple animate-spin" />
            ) : (
              <FiDownload size={15} />
            )}
            Download
          </button>
        </div>
      )}
    </div>
  );
}
