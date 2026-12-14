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
    warning: 'bg-[#fef6e4] text-[#9a5b04] border-[#f6dfa8]',
    danger: 'bg-[#fdecea] text-[#c22a20] border-[#f6cbc7]',
    info: 'bg-[#edf5f2] text-[#0f4c3a] border-[#cbe0d8]',
    neutral: 'bg-[#f1f4f2] text-[#4b5b54] border-[#dce3df]',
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
