import { Suspense, lazy } from "react";
import { LazyMotion, MotionConfig } from "motion/react";
import { projectSlug } from "./lib/route";
import { useHashScroll } from "./lib/useHashScroll";
import { PrefsProvider } from "./theme/prefs";
import { Crosshair } from "./components/Crosshair";
import { Header } from "./components/Header";
import { Hero } from "./components/Hero";
import { Work } from "./components/Work";
import { Solutions } from "./components/Solutions";
import { About } from "./components/About";
import { Contact } from "./components/Contact";
import { Footer } from "./components/Footer";

const features = () => import("./motion-features").then((r) => r.default);
const ProjectPage = lazy(() => import("./components/ProjectPage").then((r) => ({ default: r.ProjectPage })));

export default function App({ initialLang }: { initialLang?: "ar" | "en" }) {
  const slug = projectSlug();
  useHashScroll();
  return (
    <PrefsProvider urlLang initialLang={initialLang}>
      {/* reducedMotion="user": people who ask the OS for less motion get none of the transforms */}
      <LazyMotion features={features}>
      <MotionConfig reducedMotion="user">
        <Crosshair />
        <Header />
        <main>
          {slug ? (
            <Suspense fallback={<div className="pp" />}><ProjectPage slug={slug} /></Suspense>
          ) : (
            <>
              <Hero />
              <Work />
              <Solutions />
              <About />
              <Contact />
            </>
          )}
        </main>
        <Footer />
      </MotionConfig>
      </LazyMotion>
    </PrefsProvider>
  );
}
