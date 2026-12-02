import { LazyMotion, MotionConfig } from "motion/react";
import { PrefsProvider } from "./theme/prefs";
import { Crosshair } from "./components/Crosshair";
import { Header } from "./components/Header";
import { Hero } from "./components/Hero";
import { Work } from "./components/Work";
import { About } from "./components/About";
import { Contact } from "./components/Contact";
import { Footer } from "./components/Footer";

const features = () => import("./motion-features").then((r) => r.default);

export default function App() {
  return (
    <PrefsProvider>
      {/* reducedMotion="user": people who ask the OS for less motion get none of the transforms */}
      <LazyMotion features={features}>
      <MotionConfig reducedMotion="user">
        <Crosshair />
        <Header />
        <main>
          <Hero />
          <Work />
          <About />
          <Contact />
        </main>
        <Footer />
      </MotionConfig>
      </LazyMotion>
    </PrefsProvider>
  );
}
