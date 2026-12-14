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
    success: 'bg-[#eaf6ee] text-[#15774f] border-[#c6e9d2]',
    warning: 'bg-[#fdf6e3] text-[#8f6305] border-[#f3dfb0]',
    danger: 'bg-[#fdecea] text-[#c22a20] border-[#f6cbc7]',
    info: 'bg-[#eef2f6] text-[#1b3a5c] border-[#d3dfec]',
    neutral: 'bg-[#f1f5f9] text-[#4b5563] border-[#e2e8f0]',
  };

  const sizeStyles = {
    sm: 'text-[11px] px-2 py-0.5',
    md: 'text-xs px-2.5 py-0.5',
  };

  return (
    <span
      className={cn(
        'inline-flex items-center font-medium border rounded-[4px]',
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
