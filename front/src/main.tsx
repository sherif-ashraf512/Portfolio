import { StrictMode, Suspense, lazy } from "react";
import { createRoot } from "react-dom/client";
import "@fontsource-variable/cairo/wght.css";
import "@fontsource-variable/jetbrains-mono/wght.css";
import "./theme/tokens.css";
import "./styles/global.css";
import App from "./App.tsx";

/* The dashboard lives at /admin and is a separate chunk: visitors never download it. */
const isAdmin = window.location.pathname === "/admin" || window.location.pathname.startsWith("/admin/");
const Admin = lazy(() => import("./admin/AdminApp"));

createRoot(document.getElementById("root")!).render(
  <StrictMode>
    {isAdmin ? <Suspense fallback={null}><Admin /></Suspense> : <App />}
  </StrictMode>,
);
