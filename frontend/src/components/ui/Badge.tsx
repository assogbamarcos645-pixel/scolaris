import React from 'react';
import { cn } from '../../utils/cn';

export interface BadgeProps extends React.HTMLAttributes<HTMLSpanElement> {
  variant?: 'success' | 'warning' | 'danger' | 'info' | 'neutral';
  size?: 'sm' | 'md';
}

export const Badge: React.FC<BadgeProps> = ({
  children,
  variant = 'neutral',
  size = 'md',
  className,
  ...props
}) => {
  const variantStyles = {
    success: 'bg-[#e8f6ef] text-[#0f5e44] border-[#bfe3d2]',
    warning: 'bg-[#fff6e5] text-[#9c6006] border-[#EE9B29]/45',
    danger: 'bg-[#fff1eb] text-[#d94e12] border-[#FF6624]/40',
    info: 'bg-[#eef2ff] text-[#2329A8] border-[#c7d2fe]',
    neutral: 'bg-[#F2E7E1] text-[#3a3550] border-[#e5d4cb]',
  };

  const sizeStyles = {
    sm: 'text-[11px] px-2 py-0.5',
    md: 'text-xs px-2.5 py-0.5',
  };

  return (
    <span
      className={cn(
        'inline-flex items-center font-medium border rounded-[6px]',
        variantStyles[variant],
        sizeStyles[size],
        className
      )}
      {...props}
    >
      {children}
    </span>
  );
};
