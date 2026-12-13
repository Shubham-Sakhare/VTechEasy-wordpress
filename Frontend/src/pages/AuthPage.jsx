import { useState } from "react";
import { useNavigate, useLocation, Link } from "react-router-dom";
import { login, register } from "../api/products.js";
import { FiMail, FiLock, FiUser, FiPhone, FiEye, FiEyeOff, FiPackage } from "react-icons/fi";

export default function AuthPage() {
  const navigate     = useNavigate();
  const location     = useLocation();
  const redirect     = location.state?.from || "/dashboard";
  const defaultMode  = location.state?.mode || "login";

  const [mode, setMode]       = useState(defaultMode); // "login" | "register"
  const [form, setForm]       = useState({ name: "", email: "", password: "", phone: "" });
  const [showPass, setShowPass] = useState(false);
  const [loading, setLoading] = useState(false);
  const [error, setError]     = useState("");

  function update(e) {
    setForm(f => ({ ...f, [e.target.name]: e.target.value }));
    setError("");
  }

  async function handleSubmit(e) {
    e.preventDefault();
    setError("");
    setLoading(true);

    try {
      if (mode === "login") {
        await login(form.email, form.password);
      } else {
        await register({ name: form.name, email: form.email, password: form.password, phone: form.phone });
      }
      navigate(redirect, { replace: true });
    } catch (err) {
      setError(err.message || "Something went wrong. Please try again.");
    } finally {
      setLoading(false);
    }
  }

  return (
    <div className="container-x py-20 flex items-center justify-center min-h-[70vh]">
      <div className="w-full max-w-md">
        {/* Logo area */}
        <div className="mb-8 text-center">
          <div className="inline-flex items-center justify-center h-14 w-14 rounded-2xl bg-brand-purple/15 border border-brand-purple/30 mb-4">
            <FiPackage size={26} className="text-brand-purple" />
          </div>
          <h1 className="text-2xl font-bold text-white">
            {mode === "login" ? "Welcome Back" : "Create Account"}
          </h1>
          <p className="mt-1 text-sm text-muted">
            {mode === "login"
              ? "Sign in to access your purchases and license keys."
              : "Register to buy and manage your software licenses."}
          </p>
        </div>

        {/* Card */}
        <div className="rounded-2xl border border-line bg-card p-8 shadow-xl shadow-black/30">
          <form onSubmit={handleSubmit} noValidate className="space-y-4">

            {mode === "register" && (
              <Field
                icon={<FiUser size={15} />}
                label="Full Name"
                name="name"
                type="text"
                value={form.name}
                onChange={update}
                placeholder="Your Name"
                required
              />
            )}

            <Field
              icon={<FiMail size={15} />}
              label="Email Address"
              name="email"
              type="email"
              value={form.email}
              onChange={update}
              placeholder="you@example.com"
              required
            />

            {mode === "register" && (
              <Field
                icon={<FiPhone size={15} />}
                label="Phone (optional)"
                name="phone"
                type="tel"
                value={form.phone}
                onChange={update}
                placeholder="+91 9876543210"
              />
            )}

            {/* Password with toggle */}
            <div>
              <label className="block text-xs font-medium text-muted mb-1.5">Password</label>
              <div className="relative">
                <span className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-muted">
                  <FiLock size={15} />
                </span>
                <input
                  name="password"
                  type={showPass ? "text" : "password"}
                  value={form.password}
                  onChange={update}
                  placeholder={mode === "register" ? "Min 8 characters" : "Your password"}
                  required
                  minLength={mode === "register" ? 8 : 1}
                  className="w-full rounded-xl border border-line bg-ink-700 py-2.5 pl-9 pr-10 text-sm text-white placeholder:text-muted/50 focus:border-brand-purple/60 focus:outline-none focus:ring-1 focus:ring-brand-purple/40"
                />
                <button
                  type="button"
                  onClick={() => setShowPass(s => !s)}
                  className="absolute right-3 top-1/2 -translate-y-1/2 text-muted hover:text-white"
                  tabIndex={-1}
                >
                  {showPass ? <FiEyeOff size={15} /> : <FiEye size={15} />}
                </button>
              </div>
            </div>

            {error && (
              <p className="rounded-xl bg-red-500/10 border border-red-500/20 px-4 py-2.5 text-sm text-red-400">
                {error}
              </p>
            )}

            <button
              type="submit"
              disabled={loading}
              className="mt-2 w-full flex items-center justify-center gap-2 rounded-xl bg-brand-purple py-3 text-sm font-bold text-white shadow-lg shadow-brand-purple/30 transition-all hover:bg-brand-purple/90 disabled:opacity-60 disabled:cursor-not-allowed"
            >
              {loading ? (
                <>
                  <div className="h-4 w-4 rounded-full border-2 border-white/30 border-t-white animate-spin" />
                  {mode === "login" ? "Signing in…" : "Creating account…"}
                </>
              ) : (
                mode === "login" ? "Sign In" : "Create Account"
              )}
            </button>
          </form>

          {/* Switch mode */}
          <p className="mt-6 text-center text-sm text-muted">
            {mode === "login" ? (
              <>Don't have an account?{" "}
                <button onClick={() => { setMode("register"); setError(""); }} className="text-brand-purple hover:underline font-medium">
                  Register
                </button>
              </>
            ) : (
              <>Already have an account?{" "}
                <button onClick={() => { setMode("login"); setError(""); }} className="text-brand-purple hover:underline font-medium">
                  Sign In
                </button>
              </>
            )}
          </p>
        </div>

        <p className="mt-6 text-center text-xs text-muted">
          <Link to="/products" className="hover:text-brand-purple">← Back to Products</Link>
        </p>
      </div>
    </div>
  );
}

function Field({ icon, label, name, type, value, onChange, placeholder, required }) {
  return (
    <div>
      <label className="block text-xs font-medium text-muted mb-1.5">{label}</label>
      <div className="relative">
        <span className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-muted">{icon}</span>
        <input
          name={name}
          type={type}
          value={value}
          onChange={onChange}
          placeholder={placeholder}
          required={required}
          className="w-full rounded-xl border border-line bg-ink-700 py-2.5 pl-9 pr-4 text-sm text-white placeholder:text-muted/50 focus:border-brand-purple/60 focus:outline-none focus:ring-1 focus:ring-brand-purple/40"
        />
      </div>
    </div>
  );
}
