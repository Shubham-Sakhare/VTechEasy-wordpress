import { useState, useEffect } from "react";
import { useNavigate } from "react-router-dom";
import { createRazorpayOrder, verifyPayment, auth } from "../../api/products.js";
import {
  FiX, FiShoppingCart, FiMail, FiUser, FiPhone,
  FiLock, FiCheckCircle, FiKey
} from "react-icons/fi";

/**
 * BuyModal
 * Step 1: Collect customer details (or prefill if logged in).
 * Step 2: Opens Razorpay checkout.
 * Step 3: Verify payment on backend → show license key.
 */
export default function BuyModal({ product, onClose }) {
  const navigate  = useNavigate();
  const user      = auth.getUser();

  const [step, setStep]   = useState("form");   // "form" | "processing" | "success" | "error"
  const [form, setForm]   = useState({
    name:  user?.name  || "",
    email: user?.email || "",
    phone: user?.phone || "",
  });
  const [fieldError, setFieldError] = useState("");
  const [result, setResult]         = useState(null);   // { license_key, token }
  const [errorMsg, setErrorMsg]     = useState("");

  // Lock body scroll
  useEffect(() => {
    document.body.style.overflow = "hidden";
    return () => { document.body.style.overflow = ""; };
  }, []);

  function update(e) {
    setForm(f => ({ ...f, [e.target.name]: e.target.value }));
    setFieldError("");
  }

  function validate() {
    if (!form.name.trim())  return "Name is required.";
    if (!form.email.trim()) return "Email is required.";
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email)) return "Enter a valid email address.";
    return "";
  }

  async function handlePay(e) {
    e.preventDefault();
    const err = validate();
    if (err) { setFieldError(err); return; }

    setStep("processing");

    try {
      // 1. Create Razorpay order on backend
      const orderData = await createRazorpayOrder({
        product_id: product.id,
        name:       form.name,
        email:      form.email,
        phone:      form.phone,
      });

      // 2. Open Razorpay checkout
      await openRazorpay(orderData);

    } catch (err) {
      setErrorMsg(err.message || "Payment initiation failed. Please try again.");
      setStep("error");
    }
  }

  function openRazorpay(orderData) {
    return new Promise((resolve, reject) => {
      // Load Razorpay script dynamically
      if (!window.Razorpay) {
        const script = document.createElement("script");
        script.src   = "https://checkout.razorpay.com/v1/checkout.js";
        script.async = true;
        script.onerror = () => reject(new Error("Could not load Razorpay. Check your connection."));
        script.onload  = () => initRazorpay(orderData, resolve, reject);
        document.body.appendChild(script);
      } else {
        initRazorpay(orderData, resolve, reject);
      }
    });
  }

  function initRazorpay(orderData, resolve, reject) {
    const options = {
      key:         orderData.razorpay_key_id,
      amount:      orderData.amount,
      currency:    orderData.currency,
      name:        "VTechEasy",
      description: product.title,
      order_id:    orderData.razorpay_order_id,
      prefill:     orderData.prefill,
      theme:       { color: "#7c3aed" },
      modal: {
        ondismiss: () => {
          setStep("form");
          resolve();
        },
      },
      handler: async (response) => {
        try {
          // 3. Verify signature on backend
          const verification = await verifyPayment({
            razorpay_order_id:   response.razorpay_order_id,
            razorpay_payment_id: response.razorpay_payment_id,
            razorpay_signature:  response.razorpay_signature,
            db_order_id:         orderData.db_order_id,
          });

          if (verification.success) {
            // Store new auth token if returned (guest checkout creates account)
            if (verification.token && !auth.isLoggedIn()) {
              auth.setSession(verification.token, {
                id:    verification.user_id,
                name:  form.name,
                email: form.email,
                phone: form.phone,
              });
            }
            setResult(verification);
            setStep("success");
            resolve();
          } else {
            reject(new Error("Payment verification failed."));
          }
        } catch (err) {
          setErrorMsg(err.message || "Could not verify payment.");
          setStep("error");
          resolve();
        }
      },
    };

    const rzp = new window.Razorpay(options);
    rzp.on("payment.failed", (resp) => {
      setErrorMsg(resp.error?.description || "Payment failed. Please try again.");
      setStep("error");
      resolve();
    });
    rzp.open();
  }

  const price = product.sale_price ?? product.price;

  return (
    <div
      className="fixed inset-0 z-50 flex items-center justify-center p-4"
      role="dialog"
      aria-modal="true"
    >
      {/* Backdrop */}
      <div
        className="absolute inset-0 bg-black/70 backdrop-blur-sm"
        onClick={step === "success" ? undefined : onClose}
      />

      {/* Panel */}
      <div className="relative w-full max-w-md rounded-2xl border border-line bg-card shadow-2xl shadow-black/50">
        {/* Close */}
        {step !== "processing" && (
          <button
            onClick={step === "success" ? () => navigate("/dashboard") : onClose}
            className="absolute right-4 top-4 rounded-lg p-1.5 text-muted hover:bg-line hover:text-white transition-all"
          >
            <FiX size={18} />
          </button>
        )}

        {/* ── FORM step ── */}
        {step === "form" && (
          <div className="p-6">
            <div className="mb-5">
              <h2 className="text-xl font-bold text-white flex items-center gap-2">
                <FiShoppingCart className="text-brand-purple" size={18} />
                Complete Purchase
              </h2>
              <p className="mt-1 text-sm text-muted">Enter your details to proceed to payment.</p>
            </div>

            {/* Product summary */}
            <div className="mb-5 flex items-center gap-3 rounded-xl border border-line bg-ink-700/50 p-3">
              {product.thumbnail && (
                <img src={product.thumbnail} alt={product.title} className="h-12 w-12 rounded-lg object-cover shrink-0" />
              )}
              <div className="flex-1 min-w-0">
                <p className="text-sm font-semibold text-white truncate">{product.title}</p>
                <p className="text-xs text-muted">Single-device license</p>
              </div>
              <div className="text-right shrink-0">
                <p className="text-lg font-bold text-brand-purple">₹{price.toFixed(2)}</p>
                {product.sale_price !== null && product.sale_price !== undefined && (
                  <p className="text-xs text-muted line-through">₹{product.price.toFixed(2)}</p>
                )}
              </div>
            </div>

            <form onSubmit={handlePay} noValidate className="space-y-3">
              <ModalField icon={<FiUser size={14} />} name="name"  type="text"  value={form.name}  onChange={update} label="Full Name"  placeholder="Your Name" />
              <ModalField icon={<FiMail size={14} />} name="email" type="email" value={form.email} onChange={update} label="Email"      placeholder="you@example.com" />
              <ModalField icon={<FiPhone size={14} />} name="phone" type="tel"  value={form.phone} onChange={update} label="Phone (optional)" placeholder="+91 9876543210" />

              {fieldError && (
                <p className="text-xs text-red-400 bg-red-500/10 rounded-xl px-3 py-2">{fieldError}</p>
              )}

              <div className="pt-1">
                <button
                  type="submit"
                  className="w-full flex items-center justify-center gap-2 rounded-xl bg-brand-purple py-3 text-sm font-bold text-white shadow-lg shadow-brand-purple/30 hover:bg-brand-purple/90 transition-all"
                >
                  <FiLock size={14} />
                  Pay ₹{price.toFixed(2)} Securely
                </button>
              </div>
            </form>

            <p className="mt-3 text-center text-xs text-muted flex items-center justify-center gap-1">
              <FiLock size={10} /> Secured by Razorpay. UPI, Cards, Net Banking accepted.
            </p>
          </div>
        )}

        {/* ── PROCESSING step ── */}
        {step === "processing" && (
          <div className="p-10 text-center">
            <div className="relative mx-auto mb-5 h-16 w-16">
              <div className="absolute inset-0 rounded-full border-2 border-brand-purple/20" />
              <div className="absolute inset-0 animate-spin rounded-full border-2 border-transparent border-t-brand-purple" />
            </div>
            <h2 className="text-lg font-bold text-white">Processing…</h2>
            <p className="mt-1 text-sm text-muted">Please complete the payment in the Razorpay window.</p>
          </div>
        )}

        {/* ── SUCCESS step ── */}
        {step === "success" && (
          <div className="p-7 text-center">
            <div className="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-green-500/15 border border-green-500/30">
              <FiCheckCircle size={30} className="text-green-400" />
            </div>
            <h2 className="text-xl font-bold text-white">Payment Successful! 🎉</h2>
            <p className="mt-1 text-sm text-muted">
              Your license key has been sent to <span className="text-white font-medium">{form.email}</span>
            </p>

            {/* License key display */}
            {result?.license_key && (
              <div className="mt-5 rounded-xl border border-brand-purple/30 bg-ink p-4">
                <p className="text-xs font-semibold uppercase tracking-widest text-muted mb-2 flex items-center justify-center gap-1">
                  <FiKey size={11} /> Your License Key
                </p>
                <code className="block font-mono text-lg tracking-widest text-brand-purple break-all">
                  {result.license_key}
                </code>
                <p className="mt-2 text-xs text-muted">Enter this key in the software to activate it.</p>
              </div>
            )}

            <button
              onClick={() => navigate("/dashboard")}
              className="mt-6 w-full rounded-xl bg-brand-purple py-3 text-sm font-bold text-white hover:bg-brand-purple/90 transition-all"
            >
              Go to My Dashboard
            </button>
            <p className="mt-2 text-xs text-muted">Your license key is also saved in your dashboard.</p>
          </div>
        )}

        {/* ── ERROR step ── */}
        {step === "error" && (
          <div className="p-7 text-center">
            <div className="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-red-500/15 border border-red-500/20">
              <FiX size={24} className="text-red-400" />
            </div>
            <h2 className="text-lg font-bold text-white">Payment Failed</h2>
            <p className="mt-1 text-sm text-muted">{errorMsg}</p>
            <button
              onClick={() => setStep("form")}
              className="mt-5 w-full rounded-xl bg-brand-purple py-3 text-sm font-bold text-white hover:bg-brand-purple/90 transition-all"
            >
              Try Again
            </button>
          </div>
        )}
      </div>
    </div>
  );
}

function ModalField({ icon, label, name, type, value, onChange, placeholder }) {
  return (
    <div>
      <label className="block text-xs font-medium text-muted mb-1">{label}</label>
      <div className="relative">
        <span className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted">{icon}</span>
        <input
          name={name}
          type={type}
          value={value}
          onChange={onChange}
          placeholder={placeholder}
          className="w-full rounded-xl border border-line bg-ink-700 py-2.5 pl-9 pr-4 text-sm text-white placeholder:text-muted/50 focus:border-brand-purple/60 focus:outline-none focus:ring-1 focus:ring-brand-purple/40"
        />
      </div>
    </div>
  );
}
