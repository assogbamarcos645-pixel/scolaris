import React, { ButtonHTMLAttributes } from 'react';
import { cn } from '../../utils/cn';
import { Spinner } from './Spinner';

export interface ButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
  variant?: 'primary' | 'secondary' | 'outline' | 'danger' | 'ghost';
  size?: 'sm' | 'md' | 'lg';
  isLoading?: boolean;
}

export const Button: React.FC<ButtonProps> = ({
  children,
  className,
  variant = 'primary',
  size = 'md',
  isLoading = false,
  disabled,
  ...props
}) => {
  const baseStyles =
    'inline-flex items-center justify-center rounded-[10px] transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#7eb7a3] focus:ring-offset-1 disabled:opacity-50 disabled:cursor-not-allowed select-none';

  const variantStyles = {
    primary: 'bg-[#0f4c3a] text-white font-semibold hover:bg-[#0b3b2d]',
    secondary: 'bg-[#edf5f2] text-[#0f4c3a] font-medium hover:bg-[#d5e8e1]',
    outline: 'border border-[#cbd5d0] bg-white text-[#1c2421] font-medium hover:border-[#94a89f] hover:bg-[#f4f6f4]',
    danger: 'bg-[#c22a20] text-white font-semibold hover:bg-[#a6221a]',
    ghost: 'bg-transparent text-[#5c6b64] font-medium hover:bg-[#edf5f2] hover:text-[#0f4c3a]',
  };

  const sizeStyles = {
    sm: 'text-xs px-3 py-1.5 min-h-[34px] gap-1.5',
    md: 'text-sm px-4 py-2 min-h-[40px] gap-2',
    lg: 'text-sm px-5 py-2.5 min-h-[44px] gap-2',
  };

  return (
    <button
      className={cn(baseStyles, variantStyles[variant], sizeStyles[size], className)}
      disabled={disabled || isLoading}
      {...props}
    >
      {isLoading && <Spinner size="sm" className="border-t-current" />}
      {children}
    </button>
  );
};
