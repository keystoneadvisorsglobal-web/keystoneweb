"use client";

import React from "react";
import { Sparkles } from "lucide-react";
import { V2_PILLAR_HEADERS } from "@/config/v2SalesCatalog";

interface KeystoneLuminousTitleV2Props {
  chapterIndex?: number;
  primaryText: string;
  secondaryText?: string;
  compact?: boolean;
  onClick?: () => void;
}

export default function KeystoneLuminousTitleV2({
  chapterIndex = 1,
  primaryText,
  secondaryText,
  compact = false,
  onClick,
}: KeystoneLuminousTitleV2Props) {
  const hdr = V2_PILLAR_HEADERS[chapterIndex] || V2_PILLAR_HEADERS[1];

  return (
    <div
      onClick={onClick}
      role={onClick ? "button" : undefined}
      tabIndex={onClick ? 0 : undefined}
      onKeyDown={(e) => {
        if (onClick && (e.key === "Enter" || e.key === " ")) onClick();
      }}
      style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
      className={`pointer-events-auto select-none flex flex-col items-center text-center px-4 relative group max-w-4xl mx-auto ${
        compact ? "py-0.5" : "py-2"
      } ${onClick ? "cursor-pointer" : ""}`}
    >
      {/* Subtle dark readability cushion (ultra-light on mobile so 3D tunnel stays unobstructed) */}
      <div
        aria-hidden="true"
        className="pointer-events-none absolute -inset-x-6 sm:-inset-x-10 -inset-y-1 sm:-inset-y-3 rounded-full opacity-45 sm:opacity-100"
        style={{
          background:
            "radial-gradient(ellipse at 50% 50%, rgba(2, 6, 18, 0.80) 0%, rgba(2, 6, 18, 0.35) 60%, transparent 85%)",
        }}
      />

      {/* Kicker pill */}
      <div
        style={{
          backgroundColor: hdr.kickerBg,
          borderColor: hdr.kickerBorder,
          color: hdr.kickerColor,
        }}
        className={`ks-pillar-kicker relative z-10 inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-0.5 rounded-full border font-bold uppercase tracking-[0.13em] sm:tracking-[0.16em] backdrop-blur-md ${
          compact ? "text-[8.5px] sm:text-[9.5px] mb-1" : "text-[9px] sm:text-[11px] mb-1.5 sm:mb-2.5"
        }`}
      >
        <Sparkles className="w-2.5 h-2.5 sm:w-3 sm:h-3 shrink-0" />
        <span>{hdr.kicker}</span>
      </div>

      {/* Main Headline — Compact & airy on smartphone so 3D hologram & tunnel shine */}
      <h2
        style={{
          textRendering: "geometricPrecision",
          WebkitFontSmoothing: "antialiased",
          backgroundImage: hdr.titleGradient,
          WebkitBackgroundClip: "text",
          backgroundClip: "text",
          color: "transparent",
          filter: "drop-shadow(0 4px 16px rgba(0, 0, 0, 0.95))",
        }}
        className={`ks-pillar-title relative z-10 font-extrabold tracking-[0.01em] sm:tracking-[0.02em] leading-snug sm:leading-tight transition-transform duration-300 group-hover:scale-[1.01] ${
          compact
            ? "text-[14.5px] sm:text-2xl lg:text-[28px]"
            : "text-[16.5px] sm:text-4xl lg:text-[42px] max-w-[310px] sm:max-w-none"
        }`}
      >
        {secondaryText || primaryText}
      </h2>

      {!compact && hdr.subheadline && (
        <p
          style={{
            textRendering: "geometricPrecision",
            WebkitFontSmoothing: "antialiased",
            textShadow: "0 2px 12px rgba(0, 0, 0, 0.95)",
          }}
          className="ks-landscape-hide hidden sm:block relative z-10 mt-2 max-w-2xl text-xs sm:text-sm lg:text-[15px] font-medium text-slate-200/90 leading-relaxed"
        >
          {hdr.subheadline}
        </p>
      )}
    </div>
  );
}
