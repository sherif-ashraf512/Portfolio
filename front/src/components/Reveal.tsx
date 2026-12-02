import { m } from "motion/react";
import type { ReactNode } from "react";

/* Fade + rise when it scrolls into view, once. */
export function Reveal({
  children,
  delay = 0,
  className,
}: {
  children: ReactNode;
  delay?: number;
  className?: string;
}) {
  return (
    <m.div
      className={className}
      initial={{ opacity: 0, y: 18 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true, margin: "0px 0px -12% 0px" }}
      transition={{ duration: 0.8, delay, ease: [0.16, 0.84, 0.24, 1] }}
    >
      {children}
    </m.div>
  );
}
