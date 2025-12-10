// Utility composable for date formatting that works with both Laravel and MongoDB date formats
export const useDateFormatter = () => {
  const formatDate = (dateValue, options = {}) => {
    if (!dateValue) return "N/A";

    let date;

    // Handle different date formats
    if (dateValue instanceof Date) {
      date = dateValue;
    } else if (typeof dateValue === "string") {
      // Handle Laravel timestamp format (YYYY-MM-DD HH:MM:SS)
      // Handle ISO string format from MongoDB (YYYY-MM-DDTHH:MM:SS.sssZ)
      date = new Date(dateValue);
    } else if (typeof dateValue === "number") {
      // Handle Unix timestamp
      date = new Date(dateValue);
    } else {
      return "N/A";
    }

    // Check if date is valid
    if (isNaN(date.getTime())) {
      return "N/A";
    }

    // Default options
    const defaultOptions = {
      showTime: false,
      locale: "en-US",
      timeZone: undefined,
    };

    const finalOptions = { ...defaultOptions, ...options };

    try {
      if (finalOptions.showTime) {
        return date.toLocaleString(finalOptions.locale, {
          year: "numeric",
          month: "2-digit",
          day: "2-digit",
          hour: "2-digit",
          minute: "2-digit",
          timeZone: finalOptions.timeZone,
        });
      } else {
        return date.toLocaleDateString(finalOptions.locale, {
          year: "numeric",
          month: "2-digit",
          day: "2-digit",
          timeZone: finalOptions.timeZone,
        });
      }
    } catch (error) {
      console.warn("Date formatting error:", error);
      return "N/A";
    }
  };

  const formatDateTime = (dateValue, options = {}) => {
    return formatDate(dateValue, { ...options, showTime: true });
  };

  const formatRelativeTime = (dateValue) => {
    if (!dateValue) return "N/A";

    const date = new Date(dateValue);
    if (isNaN(date.getTime())) return "N/A";

    const now = new Date();
    const diffMs = now - date;
    const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));
    const diffHours = Math.floor(diffMs / (1000 * 60 * 60));
    const diffMinutes = Math.floor(diffMs / (1000 * 60));

    if (diffDays > 0) {
      return `${diffDays} day${diffDays > 1 ? "s" : ""} ago`;
    } else if (diffHours > 0) {
      return `${diffHours} hour${diffHours > 1 ? "s" : ""} ago`;
    } else if (diffMinutes > 0) {
      return `${diffMinutes} minute${diffMinutes > 1 ? "s" : ""} ago`;
    } else {
      return "Just now";
    }
  };

  return {
    formatDate,
    formatDateTime,
    formatRelativeTime,
  };
};
